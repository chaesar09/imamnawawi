<?php
// Configuration for Google Sheets (Apps Script Method)

// PASTE YOUR WEB APP URL BELOW
$scriptUrl = 'https://script.google.com/macros/s/AKfycbzm0G8Yeh_LSor3mjt9PW69f0i8f_kdgh2cj6Ja6fBj4faz2MuWwFFhoCE-13M-pcuH/exec'; 



require_once 'google_sheets_db.php';

// Initialize directly since user provided the URL
$db = new GoogleSheetsDB($scriptUrl);


