#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <time.h>
const char* ssid = "yyy";
const char* password = "12345678";
const char* serverName = "https://syeril.ftiunwaha.my.id/AI_Erdi/receive_data.php";
const char* deviceId = "ESP32_MOISTURE_01";
const int MOISTURE_PIN = 34;
const long READ_INTERVAL_MS = 30000; // 30 detik
const char* ntpServer = "pool.ntp.org";
const long gmtOffset_sec = 25200; // GMT+7 WIB
const int daylightOffset_sec = 0;
unsigned long lastSendTime = 0;
void setup() {
  Serial.begin(115200);
  pinMode(MOISTURE_PIN, INPUT);
  WiFi.begin(ssid, password);
  Serial.print("Connecting to WiFi");
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nWiFi Connected!");
  Serial.print("IP Address: ");
  Serial.println(WiFi.localIP());
  configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);
  Serial.println("Time initialized");
}
void loop() {
  // Auto reconnect WiFi
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi lost. Reconnecting...");
    WiFi.disconnect();
    WiFi.reconnect();
    delay(5000);
    return;
  }
  if (millis() - lastSendTime >= READ_INTERVAL_MS) {
    int moistureValue = analogRead(MOISTURE_PIN);
    Serial.printf("Moisture reading: %d\n", moistureValue);

    sendDataHTTPS(moistureValue);
    lastSendTime = millis();
  }
}
void sendDataHTTPS(int sensorValue) {
  WiFiClientSecure client;
  client.setInsecure(); // Abaikan SSL supaya langsung konek
  HTTPClient http;
  Serial.println("Connecting to server...");
  if (http.begin(client, serverName)) {
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    struct tm timeinfo;
    String timestampStr = "";
    if (getLocalTime(&timeinfo)) {
      char buffer[20];
      strftime(buffer, sizeof(buffer), "%Y-%m-%d %H:%M:%S", &timeinfo);
      timestampStr = String(buffer);
    }
    String postData =
      "moisture_level=" + String(sensorValue) +
      "&device_id=" + String(deviceId);

    if (timestampStr != "") {
      postData += "&timestamp=" + timestampStr;
    }
    int httpCode = http.POST(postData);
    if (httpCode > 0) {
      String payload = http.getString();
      Serial.printf("HTTP Code: %d\nResponse: %s\n", httpCode, payload.c_str());
    } else {
      Serial.printf("POST Error: %d\n", httpCode);
    }
    http.end();
  } else {
    Serial.println("Failed to connect to server!");
  }
}
