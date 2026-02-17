# ☀️ PrestaShop Travel Weather Module

> **A smart, dynamic weather forecasting tool for travel agencies using PrestaShop.**  
> This module automatically calculates and displays weather predictions for specific trip dates by analyzing historical climate data and real-time forecasts.

---

## 📸 Screenshots

<p align="center">
  <img src="screenshots/screenshot1.png" alt="Travel Weather Plugin UI" width="45%">
  <img src="screenshots/screenshot2.png" alt="Travel Weather Plugin Details" width="45%">
</p>

---

## 🚀 Overview

The **Travel Weather Plugin** solves a common problem for travel e-commerce: *"What will the weather be like during my trip?"*  

Instead of showing generic monthly averages, this module reads the **specific dates selected by the customer** (e.g., *Jan 19 - Jan 25*) and fetches precise historical weather data for that exact week from the previous year. This provides customers with a data-backed expectation of their trip's conditions.

---

## ✨ Key Features

- **🌍 Automatic Geolocation**  
  Dynamically resolves product location using the **Open-Meteo Geocoding API** based on product features (e.g., *Country*, *City*).

- **📅 Intelligent Date Parsing**  
  Extracts start and end dates directly from product attribute names using Regex. Supports formats like `DD.MM.YYYY` or `DD-MM-YYYY`.

- **🔄 AJAX-Ready (Dynamic Updates)**  
  Includes a custom handler for PrestaShop's AJAX product refresh. The weather widget **updates instantly** when a customer selects a different date variant, ensuring accurate data without page reloads.

- **⏳ "Time Machine" Logic**  
  For future trips, the module queries historical data from exactly **one year prior** to provide the most accurate "statistical prediction" available.

- **📊 Data Aggregation**  
  Calculates the **arithmetic mean** for temperature and determines the **weather mode** (most frequent weather condition) for the selected period.

---

## 🛠️ Technical Details

### How it works (The Algorithm)

1.  **Context Detection**: The module hooks into `displayProductAdditionalInfo`. It detects the current product and the selected attribute combination.
2.  **AJAX Interception**: Checks `Tools::getValue('group')` to detect variant switches. If a switch occurs, it forces a recalculation of the Attribute ID to ensure data accuracy.
3.  **Regex Parsing**: Scans the attribute name (e.g., *"Trip: 12.07.2025 - 19.07.2025"*) to extract the date range.
4.  **API Requests**:
    *   **Geocoding**: Converts text location (e.g., "Zakopane, PL") into Latitude/Longitude.
    *   **Archive API**: Fetches daily weather data for the calculated timeframe (Current Year - 1).
    *   **Current API**: Fetches live weather for the current moment.
5.  **Rendering**: Data is processed (translating WMO codes, averaging temps) and rendered via Smarty templates.

### The AJAX Challenge & Solution

One of the main challenges in PrestaShop 1.7/8 is that the standard `$params` array often returns the **default** product attribute ID during an AJAX refresh, rather than the one the user just selected.

To resolve this, I implemented a fallback logic that inspects the POST data directly:

```php
// Logic to handle PrestaShop's AJAX product refresh
$groups = Tools::getValue('group');
if (is_array($groups)) {
    // Force calculation of the specific Product Attribute ID based on POST data
    $id_product_attribute_ajax = Product::getIdProductAttributeByIdAttributes(
        $id_product,
        $groups,
        true // findBestMatch
    );
    if ($id_product_attribute_ajax) {
        $id_product_attribute = (int) $id_product_attribute_ajax;
    }
}
```

---

## ⚙️ Installation & Configuration

### 1. Installation
1.  **Clone/Download**: Download the repository into your `/modules/` directory.
    ```bash
    cd modules
    git clone https://github.com/your-username/ps_weatherplugin.git
    ```
2.  **Install**: Go to **PrestaShop Back Office > Module Manager** and install **ps_weatherplugin**.

### 2. Product Setup
To make the plugin work for a product, ensure the following:

*   **Features**: Define features for **Kraj** (Country) and **Miasto** (City) or **Miejscowość**.
*   **Attributes**: Create product Attributes (Combinations) with the date range in their names.
    *   *Example Format:* `15.07.2025 - 20.07.2025`

---

## 📦 Dependencies

*   **PrestaShop**: 1.7.x or 8.x
*   **PHP**: 7.4+
*   **External Service**: [Open-Meteo API](https://open-meteo.com) (No API Key required for non-commercial use).

---
