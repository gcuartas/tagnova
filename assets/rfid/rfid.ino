#include <SPI.h>
#include <MFRC522.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include "secrets.h"

// Pines del módulo RFID RC522 (ajusta según tu conexión)
#define SS_PIN 5     // Pin para el Chip Select (CS)
#define RST_PIN 15   // Pin para el Reset (RST) (cambiado a GPIO 15)
MFRC522 mfrc522(SS_PIN, RST_PIN);

// Buzzer activo conectado al pin D13 (GPIO 13)
const int buzzerPin = 13;

// WiFi credentials (loaded from secrets.h)
const char* ssid = WIFI_SSID;
const char* password = WIFI_PASSWORD;

// Server endpoints (loaded from secrets.h)
const char* obtenerModoURL = OBTENER_MODO_URL;
const char* controlAccesoURL = CONTROL_ACCESO_URL;

// API Key for server authentication (loaded from secrets.h)
const char* deviceApiKey = DEVICE_API_KEY;

// Variables para el modo actual
// Por defecto, la ESP32 opera en modo "validar"
String modoActual = "validar";  // Default mode
String userIDRegistro = "";     // User ID for registration mode
String userName = "";           // User name for display

// Intervalo para consultar el modo (en milisegundos)
unsigned long lastModeCheck = 0;
const unsigned long modeCheckInterval = 5000;  // cada 5 segundos

unsigned long lastWiFiRetry = 0;
const unsigned long wifiRetryInterval = 10000;
const unsigned long wifiConnectTimeout = 20000;

// Variable para emitir beep continuo en modo registro
unsigned long lastRegistroBeepTime = 0;

// Inicializar el LCD (dirección I2C 0x27, 16 columnas y 2 filas)
// Usamos GPIO 4 para SDA y GPIO 16 para SCL
LiquidCrystal_I2C lcd(0x27, 16, 2);

void setup() {
  Serial.begin(115200);
  SPI.begin();
  mfrc522.PCD_Init();
  
  // Configurar el pin del buzzer como salida
  pinMode(buzzerPin, OUTPUT);
  digitalWrite(buzzerPin, LOW);

  // Connect to WiFi
  connectToWiFi();
  lastWiFiRetry = millis();
  
  // Iniciar el LCD
  Wire.begin(4, 16);  // SDA = GPIO 4, SCL = GPIO 16
  lcd.begin(16, 2);
  lcd.backlight();  // Ensure the backlight is on
  lcd.print("Acceso cerrado");
}



void loop() {
  if (WiFi.status() == WL_CONNECTED && (millis() - lastModeCheck >= modeCheckInterval)) {
    lastModeCheck = millis();
    updateMode();
  }

  // Si la ESP32 está en modo registro, emitir un beep corto cada 2 segundos
  if (modoActual == "registro" && (millis() - lastRegistroBeepTime >= 2000)) {
    beepShort();
    lastRegistroBeepTime = millis();
  }
  
  // Mostrar mensaje en el LCD que está esperando el tag
  lcd.clear();
  lcd.setCursor(0, 0);
  if (modoActual == "registro") {
    lcd.print("Esperando registro...");
  } else {
    lcd.print("Esperando acceso...");
  }

  // Verificar si hay un nuevo tag RFID
  if (!mfrc522.PICC_IsNewCardPresent() || !mfrc522.PICC_ReadCardSerial()) {
    return;
  }
  
  // Leer el código del tag sin colisiones
String rfidTag = "";
  char hexByte[3];
  for (byte i = 0; i < mfrc522.uid.size; i++) {
    sprintf(hexByte, "%02X", mfrc522.uid.uidByte[i]);
    rfidTag += hexByte;
  }
  mfrc522.PICC_HaltA();
  Serial.println("Tag detectado: " + rfidTag);
  
  // Según el modo, enviar la petición adecuada
  String url = "";
  if(modoActual == "registro") {
    url = String(controlAccesoURL) + "?accion=registro_tag&rfid=" + rfidTag + "&user_id=" + userIDRegistro;
    sendHTTP(url, false);
  } else if(modoActual == "validar") {
    url = String(controlAccesoURL) + "?accion=validar&rfid=" + rfidTag;
    sendHTTP(url, true);
  }
  
  // Revisar el modo después de procesar el tag
  updateMode();
  
  // Pequeña demora para evitar lecturas consecutivas inmediatas
  delay(500);
}

void connectToWiFi() {
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  Serial.println("Conectando a WiFi...");
  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);
  unsigned long startTime = millis();
  while (WiFi.status() != WL_CONNECTED &&
         millis() - startTime < wifiConnectTimeout) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("WiFi conectado.");
    Serial.println("Dirección IP: " + WiFi.localIP().toString());
  } else {
    Serial.print("No se pudo conectar. WiFi.status()=");
    Serial.println((int)WiFi.status());
  }
}





// Función para consultar el modo actual en el servidor
void updateMode() {
  
    if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi no conectado. Intentando reconectar...");
    connectToWiFi();
    return;
  }


  HTTPClient http;
  http.setTimeout(30000);
  http.begin(obtenerModoURL);
  http.addHeader("X-API-KEY", deviceApiKey);

    int retries = 3;  // Number of retries
    int httpCode = -1;

  for (int i = 0; i < retries; i++) {
    Serial.println("Solicitando modo desde el servidor (Intento " + String(i + 1) + ")...");
    httpCode = http.GET();

    if (httpCode == HTTP_CODE_OK) {
      String payload = http.getString();
      Serial.println("Respuesta del servidor: " + payload);

      StaticJsonDocument<256> doc;
      DeserializationError error = deserializeJson(doc, payload);

      if (!error) {
        String newMode = doc["modo"].as<String>();
        if (newMode != modoActual) {
          modoActual = newMode;
          if (modoActual == "registro") {
            userIDRegistro = doc["user_id"].as<String>();
            Serial.println("Modo: REGISTRO. User ID: " + userIDRegistro);
          } else {
            Serial.println("Modo: VALIDAR");
          }
        }
      } else {
        Serial.println("Error al parsear JSON: " + String(error.c_str()));
      }
      break;  // Exit retry loop if request is successful
    } else {
      Serial.println("Error en la solicitud HTTP, código: " + String(httpCode));
      delay(2000);  // Wait before retrying
    }
  }

  if (httpCode != HTTP_CODE_OK) {
    Serial.println("Error: No se pudo conectar al servidor después de " + String(retries) + " intentos.");
  }

  http.end();
}

// Función para enviar una petición HTTP GET y, si corresponde, emitir beeps según la respuesta
// Si beepOnValidate es true, se procesará la respuesta para emitir beepLong o beepTripleShort
void sendHTTP(String url, bool beepOnValidate) {
  if(WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    http.setTimeout(30000);
    http.begin(url);
    http.addHeader("X-API-KEY", deviceApiKey);
    int httpCode = http.GET();
    if(httpCode > 0) {
      String response = http.getString();
      Serial.println("Respuesta del servidor: " + response);
      if (beepOnValidate) {
        if (response.indexOf("Acceso validado") != -1) {
          beepLong();
          
          // Extraer el nombre completo antes de " - Acceso validado"
          int index = response.indexOf(" -");
          if (index != -1) {
            userName = response.substring(0, index); // Obtener el nombre completo (nombres apellidos)
          }
          
          // Mostrar el nombre en el LCD
          lcd.clear();
          lcd.setCursor(0, 0);
          lcd.print("Acceso permitido");
          lcd.setCursor(0, 1);
          lcd.print(userName);
          delay(1500); // Mantener el mensaje durante 1.5 segundos
        } else if (response.indexOf("RFID no registrado") != -1) {
          beepTripleShort();
          lcd.clear();
          lcd.setCursor(0, 0);
          lcd.print("Acceso denegado");
          lcd.setCursor(0, 1);
          lcd.print("Tag no registrado");
          delay(1500); // Mostrar mensaje durante 3 segundos
        }
      }
    } else {
      Serial.println("Error en HTTP GET, código: " + String(httpCode));
    }
    http.end();
  } else {
    Serial.println("WiFi no conectado.");
  }
}


// Función para emitir un beep corto (100 ms) con buzzer activo
void beepShort() {
  digitalWrite(buzzerPin, HIGH);
  delay(50);
  digitalWrite(buzzerPin, LOW);
  delay(100);
}


// Función para emitir un beep largo (1 segundo)
void beepLong() {
  digitalWrite(buzzerPin, HIGH);
  delay(1000);
  digitalWrite(buzzerPin, LOW);
  delay(100);
}

// Función para emitir tres beeps cortos seguidos
void beepTripleShort() {
  for (int i = 0; i < 3; i++) {
    digitalWrite(buzzerPin, HIGH);
    delay(50);
    digitalWrite(buzzerPin, LOW);
    delay(70);
  }
}
