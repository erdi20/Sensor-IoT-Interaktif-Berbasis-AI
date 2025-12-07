#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>

// Ganti sesuai jaringan & server Anda
const char* ssid = "asix";
const char* password = "lailatuss";
const char* serverName = "https://rinandals.ftiunwaha.my.id/sensor_ai/receive_data.php"; // pastikan benar (https/http)
const char* ntpServer = "pool.ntp.org";

const long gmtOffset_sec = 25200;
const int daylightOffset_sec = 0;

const int waterVoltagePin = 34;
const long DATA_SEND_INTERVAL_MS = 60000;

unsigned long lastSendTime = 0;
bool wifiConnected = false;

void sendDataToServer(String data);

void setup() {
  Serial.begin(115200);
  while(!Serial) { delay(10); }
  Serial.println("Setup started...");

  Serial.print("Connecting to WiFi: ");
  Serial.println(ssid);
  WiFi.begin(ssid, password);
  int attempts=0;
  const int maxAttempts = 20;
  while (WiFi.status() != WL_CONNECTED && attempts < maxAttempts) {
    delay(1000);
    Serial.print(".");
    attempts++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi connected!");
    Serial.print("IP: "); Serial.println(WiFi.localIP());
    configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);
    wifiConnected = true;
  } else {
    Serial.println("\nWiFi connection failed.");
    wifiConnected = false;
  }

  Serial.println("Ready for water level monitoring.");
}

void loop() {
  if (WiFi.status() == WL_CONNECTED) {
    wifiConnected = true;
  } else {
    wifiConnected = false;
    WiFi.begin(ssid, password);
    delay(1000);
    return;
  }

  if (wifiConnected && (millis() - lastSendTime >= DATA_SEND_INTERVAL_MS)) {
    lastSendTime = millis();

    int rawVoltageReading = analogRead(waterVoltagePin);
    String dataToSend = String(rawVoltageReading);
    Serial.print("ADC raw: "); Serial.println(dataToSend);
    sendDataToServer(dataToSend);
  }

  delay(100);
}

void sendDataToServer(String data) {
  if (!wifiConnected) {
    Serial.println("WiFi not connected. Skipping send.");
    return;
  }

  HTTPClient http;
  http.begin(serverName);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");

  struct tm timeinfo;
  String timestampStr = "";
  if (getLocalTime(&timeinfo)) {
    char timeStr[21];
    strftime(timeStr, sizeof(timeStr), "%Y-%m-%d %H:%M:%S", &timeinfo);
    timestampStr = String(timeStr);
  }

  String httpRequestData = "voltage_reading=" + data + "&device_id=ESP32_WATER_01";
  if (timestampStr.length() > 0) {
    httpRequestData += "&timestamp=" + timestampStr;
  }

  Serial.print("POST data: "); Serial.println(httpRequestData);
  int httpResponseCode = http.POST(httpRequestData);

  if (httpResponseCode > 0) {
    Serial.printf("HTTP Response code: %d\n", httpResponseCode);
    String response = http.getString();
    Serial.println("Server response: " + response);
  } else {
    Serial.printf("HTTP POST failed, error: %s (Code: %d)\n", http.errorToString(httpResponseCode).c_str(), httpResponseCode);
  }

  http.end();
}
