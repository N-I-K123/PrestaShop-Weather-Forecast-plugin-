<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class Ps_WeatherPlugin extends Module
{
    public function __construct()
    {
        $this->name = 'ps_weatherplugin';
        $this->tab = 'front_office_features';
        $this->version = '1.0.7';
        $this->author = 'Krzysztof';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Weather Plugin');
        $this->description = $this->l('Wyświetla pogodę precyzyjnie dla dat z atrybutów.');
    }

    public function install()
    {
        return parent::install() && $this->registerHook('displayProductAdditionalInfo');
    }

    public function hookDisplayProductAdditionalInfo($params)
    {
        $id_product = (int) $params['product']['id_product'];

        $id_product_attribute = (int) ($params['product']['id_product_attribute'] ?? 0);

        $groups = Tools::getValue('group');
        if (is_array($groups)) {
            $id_product_attribute_ajax = Product::getIdProductAttributeByIdAttributes(
                $id_product,
                $groups,
                true
            );
            if ($id_product_attribute_ajax) {
                $id_product_attribute = (int) $id_product_attribute_ajax;
            }
        }

        $featuresData = $this->getProductFeatures($params, ['Kraj', 'Miasto', 'Miejscowość', 'Miesiąc']);

        $country = $featuresData['Kraj'] ?? null;
        $city = $featuresData['Miasto'] ?? $featuresData['Miejscowość'] ?? null;
        $fallbackMonth = $featuresData['Miesiąc'] ?? null;

        if (!$city || !$country) {
            return "";
        }

        $dateRange = null;

        $datesFromAttr = $this->parseDatesFromCombination($id_product_attribute);

        if ($datesFromAttr) {
            $dateRange = $datesFromAttr;
        }

        // --- Location ---
        $latitude = null;
        $longitude = null;
        $apiError = null;

        $location = $this->getLocation($country, $city);
        if ($location) {
            $latitude = $location['latitude'];
            $longitude = $location['longitude'];
        } else {
            $apiError = "Nie znaleziono geolokalizacji: $city, $country";
        }

        if ($apiError) {
            return "";
        }

        // --- Getting weather data ---
        $historical = null;
        $current = null;
        $displayLabel = '';

        if ($latitude !== null && $longitude !== null) {

            if ($dateRange) {
                $historical = $this->getHistoryByExactDates($latitude, $longitude, $dateRange['start'], $dateRange['end']);
                $startShow = date('d.m', strtotime($dateRange['start']));
                $endShow = date('d.m', strtotime($dateRange['end']));

                $displayLabel = "Tak było rok temu ($startShow - $endShow)";

                if (!$historical)
                    $apiError = $apiError ?: 'Brak danych historycznych.';
            } elseif ($fallbackMonth) {
                $historical = $this->getHistoryByMonthName($latitude, $longitude, $fallbackMonth);
                $displayLabel = "Średnia pogoda: $fallbackMonth";
            } else {
                $displayLabel = "Pogoda teraz";
            }

            $current = $this->getWeatherData($latitude, $longitude);
        }

        $histDesc = $histIcon = null;
        $currDesc = $currIcon = null;

        if ($historical && isset($historical['weather_code'])) {
            $t = $this->translateWeatherCode($historical['weather_code']);
            $histDesc = $t['label'];
            $histIcon = $t['icon'];
        }
        if ($current && isset($current['weather_code'])) {
            $t = $this->translateWeatherCode($current['weather_code']);
            $currDesc = $t['label'];
            $currIcon = $t['icon'];
        }

        $this->context->smarty->assign([
            'my_error' => $apiError,
            'hist_label' => $displayLabel,
            'hist_temp' => $historical['temperature'] ?? null,
            'hist_desc' => $histDesc,
            'hist_icon' => $histIcon,
            'curr_temp' => $current['temperature'] ?? null,
            'curr_desc' => $currDesc,
            'curr_icon' => $currIcon,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/display.tpl');
    }

    private function parseDatesFromCombination($id_product_attribute)
    {
        if ($id_product_attribute <= 0)
            return null;

        $id_lang = (int) $this->context->language->id;

        $sql = 'SELECT al.name
                FROM `' . _DB_PREFIX_ . 'product_attribute_combination` pac
                LEFT JOIN `' . _DB_PREFIX_ . 'attribute_lang` al 
                ON (pac.id_attribute = al.id_attribute AND al.id_lang = ' . $id_lang . ')
                WHERE pac.id_product_attribute = ' . (int) $id_product_attribute;

        $results = Db::getInstance()->executeS($sql);

        if (!$results)
            return null;

        //Date pattern
        $pattern = '/(\d{2})[\.\-](\d{2})[\.\-](\d{4})/';

        foreach ($results as $row) {
            $text = $row['name'];
            if (preg_match_all($pattern, $text, $matches)) {
                if (count($matches[0]) >= 1) {
                    $dateStr1 = str_replace('-', '.', $matches[0][0]);
                    $dateStartObj = DateTime::createFromFormat('d.m.Y', $dateStr1);


                    if (isset($matches[0][1])) {
                        $dateStr2 = str_replace('-', '.', $matches[0][1]);
                        $dateEndObj = DateTime::createFromFormat('d.m.Y', $dateStr2);
                    } else {
                        $dateEndObj = clone $dateStartObj;
                    }

                    if ($dateStartObj && $dateEndObj) {
                        $dateStartObj->modify('-1 year');
                        $dateEndObj->modify('-1 year');

                        return [
                            'start' => $dateStartObj->format('Y-m-d'),
                            'end' => $dateEndObj->format('Y-m-d')
                        ];
                    }
                }
            }
        }
        return null;
    }

    private function getHistoryByExactDates($latitude, $longitude, $startDate, $endDate)
    {
        $url = 'https://archive-api.open-meteo.com/v1/archive'
            . '?latitude=' . urlencode($latitude)
            . '&longitude=' . urlencode($longitude)
            . '&start_date=' . $startDate
            . '&end_date=' . $endDate
            . '&daily=weathercode,temperature_2m_mean'
            . '&timezone=auto';

        return $this->processHistoryResponse($url);
    }

    private function getHistoryByMonthName($latitude, $longitude, $monthName)
    {
        $monthNumber = $this->monthToNumber($monthName);
        if (!$monthNumber)
            return null;

        $year = (int) date('Y') - 1;
        $startDate = sprintf('%04d-%02d-01', $year, $monthNumber);
        $endDate = date("Y-m-t", strtotime($startDate));

        $url = 'https://archive-api.open-meteo.com/v1/archive'
            . '?latitude=' . urlencode($latitude)
            . '&longitude=' . urlencode($longitude)
            . '&start_date=' . $startDate
            . '&end_date=' . $endDate
            . '&daily=weathercode,temperature_2m_mean'
            . '&timezone=auto';

        return $this->processHistoryResponse($url);
    }

    private function processHistoryResponse($url)
    {
        $data = $this->makeApiCall($url);

        if (!is_array($data) || !isset($data['daily']['temperature_2m_mean'])) {
            return null;
        }

        $temps = array_filter($data['daily']['temperature_2m_mean'], function ($v) {
            return $v !== null;
        });
        if (empty($temps))
            return null;

        $avgTemp = array_sum($temps) / count($temps);

        $codes = $data['daily']['weathercode'];
        $codeCounts = array_count_values($codes);
        arsort($codeCounts);
        $mostFrequentCode = array_key_first($codeCounts);

        return [
            'temperature' => round($avgTemp, 1),
            'weather_code' => $mostFrequentCode
        ];
    }

    private function getWeatherData($latitude, $longitude)
    {
        $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . urlencode($latitude) . '&longitude=' . urlencode($longitude) . '&current=temperature_2m,weathercode&timezone=auto';
        $response = $this->makeApiCall($url);
        return ($response && isset($response['current'])) ? ['temperature' => $response['current']['temperature_2m'], 'weather_code' => $response['current']['weathercode']] : null;
    }

    private function getProductFeatures($params, $names)
    {
        $id_product = (int) $params['product']['id_product'];
        $product = new Product($id_product);
        $features = $product->getFrontFeatures($this->context->language->id);
        $results = [];
        if (!empty($features)) {
            foreach ($features as $feature) {
                if (in_array($feature['name'], $names))
                    $results[$feature['name']] = $feature['value'];
            }
        }
        return $results;
    }

    private function makeApiCall($url)
    {
        $context = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false], 'http' => ['timeout' => 5]]);
        $response = @file_get_contents($url, false, $context);
        return $response ? json_decode($response, true) : null;
    }

    private function getLocation($country, $city)
    {
        $countryCode = $this->countryDictionary($country);
        if (!$countryCode || !$city)
            return null;
        $url = 'https://geocoding-api.open-meteo.com/v1/search?name=' . urlencode($city) . '&count=5&language=pl&format=json';
        $data = $this->makeApiCall($url);
        if (!isset($data['results']))
            return null;
        foreach ($data['results'] as $result) {
            if (isset($result['country_code']) && strtoupper($result['country_code']) === strtoupper($countryCode))
                return ['latitude' => (float) $result['latitude'], 'longitude' => (float) $result['longitude']];
        }
        return null;
    }

    private function translateWeatherCode($code)
    {
        $code = (int) $code;
        $label = 'Nieznana';
        $icon = '❓';
        if ($code === 0) {
            $label = 'Słonecznie';
            $icon = '☀️';
        } elseif (in_array($code, [1, 2, 3])) {
            $label = 'Zachmurzenie';
            $icon = '⛅';
        } elseif (in_array($code, [45, 48])) {
            $label = 'Mgła';
            $icon = '🌫️';
        } elseif (in_array($code, [51, 53, 55, 56, 57])) {
            $label = 'Mżawka';
            $icon = '💧';
        } elseif (in_array($code, [61, 63, 65, 66, 67])) {
            $label = 'Deszcz';
            $icon = '☔';
        } elseif (in_array($code, [71, 73, 75, 77])) {
            $label = 'Śnieg';
            $icon = '❄️';
        } elseif (in_array($code, [80, 81, 82])) {
            $label = 'Ulewa';
            $icon = '🌧️';
        } elseif (in_array($code, [95, 96, 99])) {
            $label = 'Burza';
            $icon = '⚡';
        }
        return ['label' => $label, 'icon' => $icon];
    }

    private function countryDictionary($country)
    {
        $map = [
            'Polska' => 'PL',
            'Poland' => 'PL',
            'Niemcy' => 'DE',
            'Germany' => 'DE',
            'Austria' => 'AT',
            'Francja' => 'FR',
            'France' => 'FR',
            'Włochy' => 'IT',
            'Italy' => 'IT',
            'Hiszpania' => 'ES',
            'Spain' => 'ES',
            'Grecja' => 'GR',
            'Chorwacja' => 'HR',
            'Turcja' => 'TR',
            'Egipt' => 'EG',
            'Tunezja' => 'TN',
            'Portugalia' => 'PT',
            'Bułgaria' => 'BG',
            'Czechy' => 'CZ',
            'Wielka Brytania' => 'GB',
            'Stany Zjednoczone' => 'US',
            'USA' => 'US'
        ];
        return $map[trim($country)] ?? null;
    }

    private function monthToNumber($month)
    {
        $month = trim(Tools::strtolower((string) $month));
        $map = [
            'styczeń' => 1,
            'styczen' => 1,
            'january' => 1,
            'luty' => 2,
            'february' => 2,
            'marzec' => 3,
            'march' => 3,
            'kwiecień' => 4,
            'kwiecien' => 4,
            'april' => 4,
            'maj' => 5,
            'may' => 5,
            'czerwiec' => 6,
            'june' => 6,
            'lipiec' => 7,
            'july' => 7,
            'sierpień' => 8,
            'sierpien' => 8,
            'august' => 8,
            'wrzesień' => 9,
            'wrzesien' => 9,
            'september' => 9,
            'październik' => 10,
            'pazdziernik' => 10,
            'october' => 10,
            'listopad' => 11,
            'november' => 11,
            'grudzień' => 12,
            'grudzien' => 12,
            'december' => 12
        ];
        return $map[$month] ?? null;
    }
}