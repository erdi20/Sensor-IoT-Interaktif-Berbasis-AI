#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <time.h>
const char* ssid = "asix";
const char* password = "lailatuss";
const char* serverName = "https://rochil.ftiunwaha.my.id/sensor_ia/receive_data.php";

const int pirPin = 34;
int lastMovementState = LOW;
const char* ntpServer = "pool.ntp.org";
const long gmtOffset_sec = 25200;
const int daylightOffset_sec = 0;
void setup() {
  Serial.begin(115200);
  pinMode(pirPin, INPUT);
  Serial.println("Menghubungkan ke WiFi...");
  WiFi.begin(ssid, password);
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 20) {
    delay(500);
    Serial.print(".");
    attempts++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi connected!");
    Serial.println(WiFi.localIP());
    configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);
  } else {
    Serial.println("\nGagal konek WiFi. Restart ESP.");
    delay(5000);
    ESP.restart();
  }
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi terputus. Reconnecting...");
    WiFi.disconnect();
    WiFi.reconnect();
    delay(5000);
    return;
  }
  int currentMovementState = digitalRead(pirPin);
  if (currentMovementState == HIGH && lastMovementState == LOW) {
    Serial.println("Gerakan terdeteksi!");
    sendDataToServer("1");
  }
  lastMovementState = currentMovementState;
  delay(500);
}
void sendDataToServer(String status) {
  WiFiClientSecure client;
  client.setInsecure(); // skip SSL cert validation
  HTTPClient http;
  if (http.begin(client, serverName)) {
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    // Ambil waktu NTP
    struct tm timeinfo;
    String timestampStr = "0000-00-00 00:00:00";
    if (getLocalTime(&timeinfo)) {
      char buffer[25];
      strftime(buffer, sizeof(buffer), "%Y-%m-%d %H:%M:%S", &timeinfo);
      timestampStr = String(buffer);
    }
    String postData = "status=" + status + "&device_id=ESP32_HC-SR505_01&timestamp=" + timestampStr;
    int httpCode = http.POST(postData);
    if (httpCode > 0) {
      Serial.printf("Server Response [%d]: %s\n", httpCode, http.getString().c_str());
    } else {
      Serial.printf("HTTP POST gagal! Error: %s\n", http.errorToString(httpCode).c_str());
    }
    http.end();
  } else {
    Serial.println("Koneksi ke server gagal (HTTP begin error).");
  }
}
