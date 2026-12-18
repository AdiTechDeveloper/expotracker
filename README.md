# Lead Form (Laravel)

A simple lead capture application that collects visitor details, optionally scans a business card, saves leads to SQLite, and sends a WhatsApp template message.

## Setup

```bash
unzip lead-form-kit.zip && cd lead-form-kit
./setup.sh
cd lead-form
php artisan serve --host=0.0.0.0
```

Open `http://localhost:8000` for the lead form and `http://localhost:8000/leads` for the lead dashboard. The default login user is `admin`; use the password entered during setup.

Requirements:

- PHP 8.2 or newer
- Composer
- SQLite PDO support

While `WHATSAPP_DRIVER=log`, WhatsApp messages are simulated and written to `storage/logs/laravel.log`. Use this mode for testing before enabling live delivery.

## How It Works

- **Business card scan:** The image is sent securely to the server, processed by Gemini, and used to prefill the name, mobile number, and company fields.
- **Validation:** Name and mobile number are required. The mobile number must contain a valid 10-digit Indian number.
- **Submission:** The lead is saved in the `leads` SQLite table, a WhatsApp template is sent, and the delivery status is stored as `sent`, `failed`, or `pending`.

## WhatsApp Template Setup

For Mart2Meta, set the API credentials and approved template in `.env`:

```dotenv
WHATSAPP_DRIVER=mart2meta
WHATSAPP_TOKEN=your_api_access_token
WHATSAPP_API_URL=https://login.mart2meta.com/api/YOUR_UID/contact/send-template
WHATSAPP_PHONE_ID=your_phone_number_id
WHATSAPP_TEMPLATE=stall_thank_you
WHATSAPP_TEMPLATE_LANG=en_US
WHATSAPP_TEMPLATE_PARAMS=name,brand
```

`WHATSAPP_TEMPLATE_PARAMS` maps values in order to the approved template placeholders: `name` fills `{{1}}`, and `brand` fills `{{2}}`. Mart2Meta accepts the values in its `parameters` field. A successful API response means the request was accepted; delivery status should be checked in Mart2Meta.

1. Open Meta Developers and add WhatsApp to your app.
2. Link a WhatsApp phone number and create a permanent System User token.
3. Copy the Phone Number ID from the API Setup page.
4. In WhatsApp Manager, create an approved template:

   - Name: `stall_thank_you`
   - Language: English
   - Category: Utility
   - Body:
     ```
     Hi {{1}}, thank you for visiting the {{2}} stall today!
     It was great meeting you. If you would like to discuss anything further, reply to this message and our team will get back to you shortly.
     ```
   - Sample variables: `{{1}} = Rahul`, `{{2}} = ABC Technologies`

5. Add the approved configuration to `.env`:

   ```dotenv
   WHATSAPP_DRIVER=cloud
   WHATSAPP_TOKEN=EAAG...
   WHATSAPP_PHONE_NUMBER_ID=123456789012345
   WHATSAPP_TEMPLATE=stall_thank_you
   WHATSAPP_TEMPLATE_LANG=en
   WHATSAPP_TEMPLATE_PARAMS=name,brand
   ```

The order in `WHATSAPP_TEMPLATE_PARAMS` determines which values fill `{{1}}`, `{{2}}`, and subsequent variables. Supported values are `name`, `company`, and `brand`. Leave the setting empty when the template has no variables.

After changing `.env`, run:

```bash
php artisan config:clear
```

## Using with Another Project

Run `./setup.sh another-folder` to create an isolated app for each event or client. Each app has its own database, brand, password, and WhatsApp settings.

To integrate the kit into an existing Laravel project, copy the files from `files/` into the project, add the settings from `config/lead.php` to `.env`, and run `php artisan migrate`. The migration creates a `leads` table, so verify that no existing table uses the same name.

## Notes

- Deploy the application to a public server or tunnel for use on a phone.
- Business card images may contain personal information. Review your Gemini API tier and privacy requirements before using card scanning.
- Check `/leads` for WhatsApp delivery errors. Common issues include an unapproved template, a mismatched template language, or an incorrect template name.
