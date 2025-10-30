# Configuración de WhatsApp con ChatGPT para Gastos

Este documento explica cómo configurar el sistema para registrar gastos mediante mensajes de WhatsApp analizados por ChatGPT.

## 📋 Requisitos

1. **Cuenta de OpenAI** con acceso a la API de ChatGPT
2. **Cuenta de Twilio** con WhatsApp habilitado
3. **Servidor público** para recibir webhooks (ngrok para desarrollo local)

## 🔑 Paso 1: Configurar OpenAI API

1. Ve a https://platform.openai.com/api-keys
2. Crea una nueva API key
3. Agrega la key a tu archivo `.env`:

```env
OPENAI_API_KEY=sk-proj-xxxxxxxxxxxxxxxxxxxxx
```

## 📱 Paso 2: Configurar Twilio WhatsApp

### 2.1 Crear cuenta en Twilio

1. Regístrate en https://www.twilio.com/try-twilio
2. Verifica tu cuenta y número de teléfono

### 2.2 Configurar WhatsApp Sandbox (para pruebas)

1. En el dashboard de Twilio, ve a **Messaging** > **Try it out** > **Send a WhatsApp message**
2. Sigue las instrucciones para unirte al sandbox:
   - Envía un mensaje al número de WhatsApp de Twilio
   - El mensaje será algo como: `join [código-único]`
3. Guarda las credenciales en tu `.env`:

```env
TWILIO_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_TOKEN=xxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_WHATSAPP_NUMBER=whatsapp:+14155238886
```

### 2.3 Configurar Webhook

1. En Twilio, ve a **Messaging** > **Try it out** > **Send a WhatsApp message**
2. En la sección "Sandbox Configuration", encuentra "WHEN A MESSAGE COMES IN"
3. Necesitas una URL pública. Si estás en desarrollo local:

#### Opción A: Usar ngrok (desarrollo local)

```bash
# Instalar ngrok
brew install ngrok  # macOS
# o descarga desde https://ngrok.com/download

# Exponer tu servidor local
ngrok http 8000
```

Tu webhook URL será:
```
https://tu-codigo-ngrok.ngrok.io/api/whatsapp/webhook
```

#### Opción B: Servidor de producción

Si ya tienes el proyecto en un servidor público:
```
https://tudominio.com/api/whatsapp/webhook
```

4. Pega la URL del webhook en Twilio y selecciona **HTTP POST**
5. Guarda los cambios

## 🧪 Paso 3: Probar el Sistema

### 3.1 Verificar configuración

Asegúrate de que tu `.env` tenga todas las variables:

```env
OPENAI_API_KEY=sk-proj-xxxxxxxxxxxxxxxxxxxxx
TWILIO_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_TOKEN=xxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_WHATSAPP_NUMBER=whatsapp:+14155238886
```

### 3.2 Enviar mensaje de prueba

Envía un mensaje de WhatsApp al número de Twilio sandbox:

```
Gasté 150 pesos en gasolina
```

o

```
Compré café por 45 pesos en el Oxxo
```

### 3.3 Respuesta esperada

Deberías recibir una respuesta como:

```
✅ Gasto registrado exitosamente

📝 Descripción: Compra de café en Oxxo
💰 Monto: $45.00
📂 Categoría: Alimentos
📅 Fecha: 2025-10-29
🆔 ID: #123
```

## 📊 Paso 4: Verificar en el Sistema

1. Inicia sesión en tu aplicación: http://localhost:8000
2. Ve a la sección **Gastos**
3. Verifica que el gasto se haya registrado correctamente

## 🎯 Ejemplos de Mensajes

El sistema entiende mensajes en lenguaje natural en español:

### Formato simple
```
Gasté 50 pesos en transporte
Compré despensa por 800
45 pesos de café
```

### Formato detallado
```
Gasté 150 pesos en gasolina en efectivo
Compré café por 45 pesos en el Oxxo con tarjeta
Pagué 500 de luz con transferencia
```

### Con ubicación
```
Gasté 200 pesos en comida en el restaurante La Rosa
```

## 🔧 Categorías Automáticas

El sistema categoriza automáticamente los gastos:

- **Alimentos (food)**: café, comida, restaurante, despensa, mercado
- **Transporte (transport)**: gasolina, uber, taxi, transporte
- **Servicios (utilities)**: luz, agua, internet, teléfono, gas
- **Suministros (supplies)**: papelería, material, insumos
- **Mantenimiento (maintenance)**: reparación, mantenimiento
- **Marketing (marketing)**: publicidad, anuncios
- **Salarios (salaries)**: nómina, sueldo, salario
- **Otros (other)**: cualquier otro gasto

## 🛠️ Solución de Problemas

### No recibo respuesta del bot

1. Verifica que el webhook esté configurado correctamente en Twilio
2. Revisa los logs de Laravel: `php artisan pail`
3. Verifica que ngrok esté corriendo (si estás en local)

### El bot no entiende mi mensaje

El mensaje debe incluir:
- Un monto (número)
- Una descripción o categoría del gasto

Ejemplo incorrecto: "Gasté mucho dinero"
Ejemplo correcto: "Gasté 100 pesos"

### Error de OpenAI API

Verifica:
1. Que tu API key sea válida
2. Que tengas créditos disponibles en tu cuenta de OpenAI
3. Los logs: `storage/logs/laravel.log`

### Error de Twilio

Verifica:
1. Que tus credenciales de Twilio sean correctas
2. Que el número de WhatsApp esté en el formato correcto: `whatsapp:+XXXXXXXXXXX`
3. Que hayas completado el proceso de unión al sandbox

## 🚀 Producción: WhatsApp Business API

Para uso en producción, necesitas:

1. **Solicitar acceso a WhatsApp Business API** a través de Twilio
2. **Verificar tu negocio** con Facebook/Meta
3. **Configurar tu número de WhatsApp Business**
4. Actualizar `TWILIO_WHATSAPP_NUMBER` con tu número real

Documentación: https://www.twilio.com/docs/whatsapp/tutorial/connect-number-business-profile

## 🔒 Seguridad

### Recomendaciones:

1. **Nunca commits tus API keys** al repositorio
2. **Usa variables de entorno** para todas las credenciales
3. **Valida webhooks de Twilio** usando firma de request (opcional, avanzado)
4. **Limita el rate de mensajes** para evitar spam
5. **Implementa autenticación por número** de teléfono

### Asociar usuarios por número de teléfono (opcional)

Actualmente el sistema asigna gastos al primer usuario admin. Para asociar por número:

1. Agrega columna `phone` a la tabla `users`:

```bash
php artisan make:migration add_phone_to_users_table
```

2. En la migración:

```php
Schema::table('users', function (Blueprint $table) {
    $table->string('phone')->unique()->nullable();
});
```

3. Actualiza el método `findOrCreateUserByPhone` en `WhatsAppWebhookController.php`:

```php
protected function findOrCreateUserByPhone(string $phoneNumber, string $profileName): ?User
{
    return User::where('phone', $phoneNumber)->first();
}
```

## 📞 Soporte

Si tienes problemas:

1. Revisa los logs: `storage/logs/laravel.log`
2. Prueba el endpoint manualmente: `curl -X POST http://localhost:8000/api/whatsapp/webhook`
3. Verifica la documentación de Twilio: https://www.twilio.com/docs/whatsapp

## 🎉 ¡Listo!

Ahora puedes registrar gastos simplemente enviando un mensaje de WhatsApp. El sistema automáticamente:

1. ✅ Recibe el mensaje vía Twilio
2. 🤖 Lo analiza con ChatGPT
3. 📊 Categoriza el gasto
4. 💾 Lo guarda en la base de datos
5. ✉️ Te envía una confirmación

¡Disfruta de tu sistema automatizado de registro de gastos!
