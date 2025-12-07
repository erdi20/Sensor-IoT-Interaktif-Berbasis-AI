#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>
#include <WiFiUdp.h>
#include <Wire.h> 
#include <Adafruit_MPU6050.h>
#include <Adafruit_Sensor.h>
const char* ssid = "yyy";
const char* password = "12345678";
const char* serverName = "https://erdim.ftiunwaha.my.id/sensor_ai/receive_data.php"; 
const int readInterval = 1000; // Interval pembacaan sensor (1 detik)
Adafruit_MPU6050 mpu;
// Pin SCL dan SDA I2C default ESP32 adalah: SCL=22, SDA=21. Pastikan koneksi fisik sudah benar.
bool wifiConnected = false; 
const char* ntpServer = "pool.ntp.org";
const long  gmtOffset_sec = 25200; // GMT+7 untuk WIB
const int   daylightOffset_sec = 0;
void setup() {
  Serial.begin(115200);
  Serial.println("Starting IMU IoT Setup...");
  Wire.begin(); // Memulai komunikasi I2C
  if (!mpu.begin()) {
    Serial.println("FATAL: Failed to find MPU6050 chip!");
  } else {
    Serial.println("MPU6050 Found & Initialized!");
    mpu.setAccelerometerRange(MPU6050_RANGE_8_G);
    mpu.setGyroRange(MPU6050_RANGE_500_DEG);
    mpu.setFilterBandwidth(MPU6050_BAND_5_HZ);
    Serial.println("Sensor configuration complete.");
  }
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
    Serial.println("\nFAILED to connect to WiFi. Check credentials.");
    wifiConnected = false; 
  }
  Serial.println("Setup complete. Device is ready to stream IMU data.");
}
void loop() {
  if (WiFi.status() == WL_CONNECTED) {
    wifiConnected = true;
  } else {
    if (wifiConnected) {
      Serial.println("WiFi connection lost. Attempting to reconnect...");
      WiFi.reconnect();
    }
    wifiConnected = false;
  }
  if (wifiConnected) {
    float accX, accY, accZ, gyroX, gyroY, gyroZ;
    sensors_event_t a, g, temp;
    mpu.getEvent(&a, &g, &temp);
    accX = a.acceleration.x;
    accY = a.acceleration.y;
    accZ = a.acceleration.z;
    gyroX = g.gyro.x;
    gyroY = g.gyro.y;
    gyroZ = g.gyro.z;
    Serial.print("IMU Data: A( ");
    Serial.print(accX, 2); Serial.print(", ");
    Serial.print(accY, 2); Serial.print(", ");
    Serial.print(accZ, 2); Serial.print(" ) G( ");
    Serial.print(gyroX, 2); Serial.print(", ");
    Serial.print(gyroY, 2); Serial.print(", ");
    Serial.print(gyroZ, 2); Serial.println(" )");
    sendDataToServer(accX, accY, accZ, gyroX, gyroY, gyroZ);
  } else {
    Serial.println("WiFi is NOT connected. Waiting...");
  }
  delay(readInterval); 
}
void sendDataToServer(float ax, float ay, float az, float gx, float gy, float gz) {
  if (wifiConnected) { 
    HTTPClient http;
    String accX_str = String(ax, 2);
    String accY_str = String(ay, 2);
    String accZ_str = String(az, 2);
    String gyroX_str = String(gx, 2);
    String gyroY_str = String(gy, 2);
    String gyroZ_str = String(gz, 2);
    struct tm timeinfo;
    String timestampStr = "0000-00-00 00:00:00"; 
    if(getLocalTime(&timeinfo)){
      char timeStr[21];
      strftime(timeStr, sizeof(timeStr), "%Y-%m-%d %H:%M:%S", &timeinfo);
      timestampStr = String(timeStr);
    } 
    String httpRequestData = "device_id=ESP32_IMU_01";
    httpRequestData += "&ax=" + accX_str;
    httpRequestData += "&ay=" + accY_str;
    httpRequestData += "&az=" + accZ_str;
    httpRequestData += "&gx=" + gyroX_str;
    httpRequestData += "&gy=" + gyroY_str;
    httpRequestData += "&gz=" + gyroZ_str;
    httpRequestData += "&timestamp=" + timestampStr;
    Serial.println("Sending: " + httpRequestData);
    http.begin(serverName); 
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    int httpResponseCode = http.POST(httpRequestData);
    if (httpResponseCode > 0) {
      Serial.printf("HTTP Response code: %d\n", httpResponseCode);
      String response = http.getString();
      Serial.println("Server Response: " + response);
    } else {
      Serial.printf("HTTP Error: %s (Code: %d)\n", http.errorToString(httpResponseCode).c_str(), httpResponseCode);
    }
    http.end(); 
  } else {
    Serial.println("Cannot send data: WiFi not connected.");
  }
}