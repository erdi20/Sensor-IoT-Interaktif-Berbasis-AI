#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>
#include <WiFiUdp.h>
#include <OneWire.h>
#include <DallasTemperature.h>
const char* ssid = "yyy"; 
const char* password = "12345678";
const char* serverName = "https://erdim.ftiunwaha.my.id/sensor_ai/receive_data.php"; 
const int oneWireBus = 4; // Data wire terhubung ke GPIO 4 (D2 pada beberapa board)
OneWire oneWire(oneWireBus);
DallasTemperature sensors(&oneWire);
float currentWaterTemp = 0.0;
bool wifiConnected = false; 
const char* ntpServer = "pool.ntp.org";
const long  gmtOffset_sec = 25200; // GMT+7 untuk WIB
const int   daylightOffset_sec = 0;
unsigned long lastSendTime = 0;
const long sendInterval = 5000; // Kirim data setiap 5 detik (5000 ms)
void setup() {
  Serial.begin(115200);
  Serial.println("\nStarting Setup for Water Temperature Monitoring...");
  sensors.begin();
  Serial.println("DS18B20 Sensor Initialized.");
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
  Serial.println("Setup complete. Device is ready to read temperature.");
}

void loop() {
  if (WiFi.status() == WL_CONNECTED) {
      wifiConnected = true;
  } else {
      wifiConnected = false;
      if (millis() - lastSendTime > 10000) { // Coba connect ulang setiap 10 detik
        Serial.println("WiFi connection lost. Attempting to reconnect...");
        WiFi.begin(ssid, password);
      }
  }
  if (wifiConnected && (millis() - lastSendTime >= sendInterval)) {
    lastSendTime = millis();
    sensors.requestTemperatures(); // Kirim perintah untuk mendapatkan suhu
    currentWaterTemp = sensors.getTempCByIndex(0); // Ambil suhu dalam Celsius (sensor pertama)
    if (currentWaterTemp != DEVICE_DISCONNECTED_C) {
      Serial.print("Current Water Temperature: ");
      Serial.print(currentWaterTemp);
      Serial.println(" *C");
      String tempStr = String(currentWaterTemp, 2); // 2 angka di belakang koma
      sendDataToServer(tempStr); 
    } else {
      Serial.println("Error: Failed to read temperature from DS18B20 sensor!");
    }
  }
  delay(100); 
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
    String httpRequestData = "temperature=" + data + "&device_id=ESP32_DS18B20_01";
    if(timestampStr != "0000-00-00 00:00:00") {
        httpRequestData += "&timestamp=" + timestampStr;
    }
    Serial.println("Payload: " + httpRequestData);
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