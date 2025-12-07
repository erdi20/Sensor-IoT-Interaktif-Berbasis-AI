#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>
#include <WiFiUdp.h>
const char* ssid = "yyy"; // Ganti dengan nama WiFi Anda
const char* password = "12345678"; // Ganti dengan password WiFi Anda
const char* serverName = "https://erdim.ftiunwaha.my.id/sensor_ai/receive_data.php"; 
const char* ntpServer = "pool.ntp.org";
const long  gmtOffset_sec = 25200; // GMT+7 untuk WIB
const int   daylightOffset_sec = 0;

// --- KONFIGURASI SENSOR ACS712 ---
const int currentSensorPin = 34; // Pin Analog ESP32 (VP, biasanya ADC1_CHANNEL0/GPIO 36)
// Nilai kalibrasi untuk ACS712 (untuk model 20A)
const float SENSITIVITY = 0.100; // 100 mV/A untuk ACS712 20A
const int   VCC_MILLIVOLT = 3300; // Tegangan ESP32 dalam mV
const int   NUM_SAMPLES = 200; // Jumlah sampel yang akan diambil
const int   ADC_RESOLUTION = 4096; // Resolusi ADC ESP32 (0-4095)
bool wifiConnected = false; 
void sendCurrentData(float currentRMS);
float readCurrentRMS();
void setupTime();

void setup() {
  Serial.begin(115200);
  Serial.println("\n[SETUP] Starting ACS712 Current Sensor Project...");
  analogReadResolution(12); // Atur resolusi ADC 12-bit (0-4095)
  Serial.print("[WIFI] Connecting to WiFi: ");
  Serial.println(ssid);
  WiFi.begin(ssid, password);
  int attempts = 0;
  const int maxAttempts = 20; 
  while (WiFi.status() != WL_CONNECTED && attempts < maxAttempts) {
    delay(500);
    Serial.print(".");
    attempts++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\n[WIFI] WiFi connected successfully!");
    Serial.print("[WIFI] IP address: ");
    Serial.println(WiFi.localIP());
    setupTime();
    wifiConnected = true; 
  } else {
    Serial.println("\n[WIFI] FAILED to connect to WiFi. Check credentials/network.");
    wifiConnected = false; 
  }
  Serial.println("[SETUP] Setup complete. Starting main loop.");
}

void loop() {
  if (WiFi.status() == WL_CONNECTED) {
    wifiConnected = true;
    float currentRMS = readCurrentRMS();
    Serial.printf("[SENSOR] Current RMS: %.3f A\n", currentRMS);
    sendCurrentData(currentRMS); 
    delay(5000); 
  } else {
    wifiConnected = false;
    Serial.println("[WIFI] Connection lost. Reconnecting...");
    WiFi.reconnect();
    delay(2000);
  }
}
void setupTime() {
  configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);
  Serial.println("[NTP] Time Sync requested...");
}
float readCurrentRMS() {
  long sumOfSquares = 0;
  for (int i = 0; i < NUM_SAMPLES; i++) {
    int sensorValue = analogRead(currentSensorPin);
    float voltageMV = (float)sensorValue * (VCC_MILLIVOLT / (float)ADC_RESOLUTION);
    float voltageOffset = VCC_MILLIVOLT / 2.0; 
    float effectiveVoltage = voltageMV - voltageOffset; 
    sumOfSquares += (long)effectiveVoltage * (long)effectiveVoltage;
    delayMicroseconds(500); 
  }
  float voltageRMS = sqrt((float)sumOfSquares / NUM_SAMPLES);
  float currentRMS = voltageRMS / SENSITIVITY;
  if (currentRMS < 0.05) {
    return 0.0; // Anggap arus nol jika di bawah threshold
  }
  return currentRMS / 1000.0; // Hasilnya dalam mA, konversi ke Ampere (A)
}
void sendCurrentData(float currentRMS) {
  if (wifiConnected) { 
    Serial.println("[HTTP] Attempting to connect to server...");
    HTTPClient http;
    http.begin(serverName); 
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    struct tm timeinfo;
    String timestampStr = "0000-00-00 00:00:00"; 
    if(getLocalTime(&timeinfo)){
      char timeStr[21];
      strftime(timeStr, sizeof(timeStr), "%Y-%m-%d %H:%M:%S", &timeinfo);
      timestampStr = String(timeStr);
      Serial.println("[NTP] Timestamp from ESP32: " + timestampStr);
    } else {
      Serial.println("[NTP] Failed to obtain time, using server time fallback.");
    }
    String httpRequestData = "current_rms=" + String(currentRMS, 3) + "&device_id=ESP32_ACS712_01";
    if(timestampStr != "0000-00-00 00:00:00") {
        httpRequestData += "&timestamp=" + timestampStr;
    }
    int httpResponseCode = http.POST(httpRequestData);
    if (httpResponseCode > 0) {
      Serial.printf("[HTTP] Response code: %d\n", httpResponseCode);
      String response = http.getString();
      Serial.println("[HTTP] Server Response:");
      Serial.println(response);
    } else {
      Serial.printf("[HTTP] Error: %s (Code: %d)\n", http.errorToString(httpResponseCode).c_str(), httpResponseCode);
    }
    http.end(); 
  } else {
    Serial.println("[HTTP] Cannot send data: WiFi not connected.");
  }
}