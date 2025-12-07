#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>
#include <WiFiUdp.h>
const int dustLedPin = 23; // Pin digital untuk mengontrol LED (V-LED)
const int dustVoutPin = 34; // Pin analog untuk membaca tegangan (Vout)
const int VREF_MV = 3300; // Referensi tegangan 3.3V (dalam mV)
const float CALIBRATION_CONSTANT = 0.17; // Konstanta kalibrasi (mg/m^3 per Volt)
const float INTERCEPT = 0.1; // Intersep (mg/m^3)
const int SAMPLE_INTERVAL_MS = 10000; // Interval pengiriman data: 10 detik
const char* ssid = "yyy";
const char* password = "12345678";
const char* serverName = "https://erdim.ftiunwaha.my.id/sensor_ai/receive_data.php"; 
bool wifiConnected = false;
const char* ntpServer = "pool.ntp.org";
const long  gmtOffset_sec = 25200; // GMT+7 untuk WIB
const int   daylightOffset_sec = 0;

void setup() {
  Serial.begin(115200);
  while(!Serial) { ; }
  Serial.println("Starting Setup...");
  pinMode(dustLedPin, OUTPUT);
  digitalWrite(dustLedPin, HIGH); // LED OFF secara default (Logika Active LOW)
  Serial.println("Dust Sensor Pins configured.");
  Serial.print("Connecting to WiFi: ");
  Serial.println(ssid);
  WiFi.begin(ssid, password);
  int attempts = 0;
  const int maxAttempts = 20; 
  while (WiFi.status() != WL_CONNECTED && attempts < maxAttempts) {
    delay(1000);
    Serial.print(".");
    attempts++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi connected successfully!");
    Serial.print("IP address: ");
    Serial.println(WiFi.localIP());
    configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);
    Serial.println("NTP Time Sync requested...");
    wifiConnected = true; 
  } else {
    Serial.println("\nFAILED to connect to WiFi.");
    wifiConnected = false; 
  }
  Serial.println("Setup complete. Device is ready for dust monitoring.");
}
float readDustSensor() {
    digitalWrite(dustLedPin, LOW); 
    delayMicroseconds(280); // Tunggu 280us untuk pembacaan stabil
    int analogValue = analogRead(dustVoutPin); 
    digitalWrite(dustLedPin, HIGH);
    delayMicroseconds(9680); // Total cycle time 10ms (10000us - 280us - 40us (approx read time))
    float voltage = analogValue * (3.3 / 4095.0); // Konversi ke Volt
    float dustDensity_mgm3 = CALIBRATION_CONSTANT * voltage - INTERCEPT;
    if (dustDensity_mgm3 < 0) {
        dustDensity_mgm3 = 0.0;
    }
    float dustDensity_ugm3 = dustDensity_mgm3 * 1000.0; 
    Serial.printf("ADC: %d, Voltage: %.2f V, Density: %.2f ug/m3\n", analogValue, voltage, dustDensity_ugm3);
    return dustDensity_ugm3;
}

void loop() {
  if (WiFi.status() == WL_CONNECTED) {
    if (!wifiConnected) {
        wifiConnected = true;
        Serial.println("WiFi reconnected.");
    }
    float currentDustDensity = readDustSensor();
    Serial.printf("Kepadatan Debu Saat Ini: %.2f µg/m³\n", currentDustDensity);
    String dataToSend = String(currentDustDensity, 2); // 2 angka di belakang koma
    sendDataToServer(dataToSend);
  } else {
    wifiConnected = false;
    Serial.println("WiFi connection lost. Attempting to reconnect...");
    WiFi.reconnect();
  }
  delay(SAMPLE_INTERVAL_MS); 
}
void sendDataToServer(String data) {
  if (wifiConnected) { 
    Serial.println("Attempting to connect to server...");
    HTTPClient http;
    http.begin(serverName); 
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    struct tm timeinfo;
    String timestampStr = "0000-00-00 00:00:00"; 
    if(getLocalTime(&timeinfo)){
      char timeStr[21];
      strftime(timeStr, sizeof(timeStr), "%Y-%m-%d %H:%M:%S", &timeinfo);
      timestampStr = String(timeStr);
      Serial.println("Timestamp from ESP32: " + timestampStr);
    } else {
      Serial.println("NTP: Failed to obtain time, using server time fallback.");
    }
    String httpRequestData = "dust_density=" + data + "&device_id=ESP32_DUST_01";
    if(timestampStr != "0000-00-00 00:00:00") {
        httpRequestData += "&timestamp=" + timestampStr;
    }
    int httpResponseCode = http.POST(httpRequestData);
    if (httpResponseCode > 0) {
      Serial.printf("HTTP Response code: %d\n", httpResponseCode);
      String response = http.getString();
      Serial.println("Server Response:");
      Serial.println(response);
    } else {
      Serial.printf("HTTP Error: %s (Code: %d)\n", http.errorToString(httpResponseCode).c_str(), httpResponseCode);
    }
    http.end(); 
  } else {
    Serial.println("Cannot send data: WiFi not connected (in sendDataToServer).");
  }
}