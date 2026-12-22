# ExpoTrack: End-to-End Workflow and Testing Guide

This guide walks through the complete ExpoTrack workflow and explains how to test it with example data. Each step describes what to do and what to expect. If the result differs, record the step number and take a screenshot to help reproduce the issue.

---

## 1. What is ExpoTrack?

At an exhibition, each company's stall receives visitors. ExpoTrack lets the stall team save visitor details on a phone in a few seconds. After a lead is saved, the visitor can automatically receive a thank-you message on WhatsApp. The organiser (Super Admin) can view events, companies, leads, reports, and exports in one place.

## 2. User roles

| Role | Sign-in page | What they can do |
|---|---|---|
| **Super Admin** (organiser) | `/login`, then `/admin` | Create events and exhibitors, assign stalls, set up exhibitor logins and WhatsApp, and view leads, reports, and Excel exports |
| **Admin users** (team members) | `/login`, then `/admin` | Have the same Super Admin access. Each person has an individual login so the Activity history shows who performed each action. An admin can be deactivated without affecting your own login. |
| **Exhibitor** (company at a stall) | `/login`, then `/exhibitor` on a phone | Save leads for visitors at their stall, record voice notes, and view their own leads |
| **Visitor** | No login | Receives a thank-you message on WhatsApp |

> An exhibitor can only view its own leads. It cannot access another company's data.

## 3. Workflow overview

```
 SUPER ADMIN                                   EXHIBITOR (phone)                  VISITOR
 ───────────                                   ──────────────────                  ───────
 1. Create an active event
 2. Create an exhibitor (company)
 3. Assign the exhibitor a stall
 4. Create the exhibitor's login ────────────► 5. Sign in and set a new password
 (WhatsApp account is ready)                   6. Create a lead:
                                                  Company + Mobile (required)
                                                  Name + Comment (optional)
                                                  Voice note (optional)
                                               7. Save the lead ──► Reference number
                                                      │
                                                      └──(background queue)──► 8. WhatsApp thank-you
 9. View activity in Dashboard, Visitor leads,
    Reports, and Excel exports
```

## 4. Example data

| Item | Example value |
|---|---|
| Event | **Build India Expo 2026**, code **`BIE26`**, status **Active**, including today's date |
| Exhibitor (company) | **Sharma Pumps Pvt Ltd**, contact person **Rakesh Sharma**, mobile **98765 00001** |
| Stall | **A-12**, Hall **Hall 1** |
| Visitor (lead) | Name **Ramesh Patel**, company **Patel Agro**, mobile **your own WhatsApp number**, comment **"I need a quote for a 5 HP pump."** |
| Second exhibitor (for the security test) | **Verma Steels**, stall **B-5** |

> Enter your own WhatsApp number as the visitor's mobile number so you can receive and verify the thank-you message.

---

## 5. One-time preparation

### 5.1 Configure the Super Admin in `.env`

In your local `.env` file, set an email address and a strong password:

```
SUPER_ADMIN_USERNAME=superadmin
SUPER_ADMIN_EMAIL=your-email@example.com
SUPER_ADMIN_PASSWORD=Expo@Admin2026!
```

The password must have at least 8 characters and include both letters and numbers (for example, `Mango@4821`).

### 5.2 Run the installation command

Open a terminal in the project folder and run this once:

```
php artisan expotrack:install
```

**Expected result:** the output includes:
- `Super admin created: …`
- `…already exists` or `…created` for the default WhatsApp account
- `ExpoTrack is installed.`

### 5.3 Keep three terminals running during testing

| Terminal | Command | Purpose |
|---|---|---|
| 1 | `php artisan serve` | Runs the website at `http://localhost:8000` |
| 2 | `php artisan queue:work` | **Sends WhatsApp messages.** If this stops, messages remain in the "Queued" state. |
| 3 | `npm run build` (once) or `npm run dev` (keep running) | Builds the CSS and JavaScript. |

> **Camera and microphone:** Browsers allow camera and microphone access only on `localhost` or over **HTTPS**. For local testing, use a laptop browser (Chrome) with a webcam and microphone. Test on a phone using the live HTTPS site.

---

## 6. Step-by-step testing

### Part A: Super Admin setup

#### Test 1: Sign in as Super Admin
1. Open `http://localhost:8000/login` in a browser.
2. Enter `superadmin` in **Username or email**, enter the password from `.env` in **Password**, and click **Log in**.

**Expected result:** the Admin **Dashboard** opens. The left menu includes Events, Companies, Visitor leads, and other sections. The counts should initially be 0.

**Additional check:** enter an incorrect password five times. After the fifth failed attempt, the account should be temporarily locked (one minute for the first lockout) and show a message similar to "try again."

#### Test 2: Two-factor authentication (optional)
1. Open **Security & password** near the bottom of the left menu.
2. Click **Set up two-factor authentication**. If a "Security check" page appears, enter your own login password.
3. Scan the QR code with Google Authenticator, enter the six-digit code, and click **Confirm and turn on**.
4. Log out and sign in again.

**Expected result:** after the password, sign-in asks for a six-digit code. You can disable 2FA with **Turn off**. This step is optional.

#### Test 3: Check the WhatsApp account
1. Under **Messages** in the menu, open **WhatsApp accounts**. A "Default (Mart2Meta)" account should appear.
2. Click **Manage**, then click **Test connection** near the top.
3. In **Send test message** on the right, enter your mobile number and click **Send test**.

**Expected result:**
- A green "Connection OK…" message appears after the connection test.
- "Test message sent…" appears, and you receive a WhatsApp message. The sample message uses "Priya" as the name and "Acme Industries" as the company.

**If it fails:** read the error message. Common causes include:
- The template name or language does not match the approved values in the Mart2Meta panel.
- The token is incorrect.

To correct the template, open **Message templates**.

#### Test 4: Create an event
1. Open **Events**, then click **+ New event**.
2. Enter:
   - Event name: `Build India Expo 2026`
   - Short code: `BIE26`
   - **Status: Active**
   - Start date: one day before today
   - End date: two days after today
3. Click **Create event**.

**Expected result:** the event page opens and shows the **Active** status.

> **Important:** a lead can only be saved for an **Active** event. For a Draft, Completed, or Archived event, the exhibitor sees "No active event."

#### Test 5: Create an exhibitor (company)
1. Open **Companies**, then click **+ New exhibitor**.
2. Enter company name `Sharma Pumps Pvt Ltd`, contact person `Rakesh Sharma`, and mobile `9876500001`.
3. In the **Login for this exhibitor** section:
   - Leave **Create login now** checked.
   - You can leave **Username** blank; ExpoTrack generates one from the company name, such as `sharmapumps123`. Or enter one, such as `sharma.pumps`.
   - A password is pre-filled, for example `Mango@4821`. Keep it, enter your own, or click **New** to generate another. The password must have at least 8 characters and include both letters and numbers.
4. Click **Create exhibitor**.

**Expected result:** the exhibitor page opens and displays a green **"✓ Login is ready"** panel with the website, username, and password. It also includes:
- **Copy login details:** copies all three values so you can paste them elsewhere.
- **Send on WhatsApp:** opens WhatsApp with a message to the exhibitor's mobile number. Click Send to deliver it.

> This panel is shown only once. If the password is lost, use Test 7 to set a new one.

#### Test 6: Assign a stall to the exhibitor
1. On the same exhibitor page, scroll to **Events & stalls**.
2. Select `Build India Expo 2026` under **Add to event**, then enter stall `A-12` and hall/zone `Hall 1`.
3. Click **Add**.

**Expected result:** the table contains a row for Build India Expo 2026 · A-12.

**Additional check:** try to assign stall `A-12` to another exhibitor at the same event. An error should appear because one stall number can only belong to one company at an event.

#### Test 7: Change the exhibitor password or create a login later

Use this if the exhibitor forgets the password or if you did not create a login during Test 5:
1. On the exhibitor page, open the **Login** panel on the right.
2. **Username** is pre-filled. Enter a new password in **New password**, or keep the pre-filled value.
3. Click **Save new password** (or **Create login** if this is the first login).

**Expected result:**
- The green **"✓ Login is ready"** panel appears with the new password.
- The old password stops working immediately.
- No additional "password confirm" page appears.

**Optional:** if **Ask them to choose their own password at first login** is checked, the exhibitor must set a new password after signing in. This is off by default.

---

### Part B: Exhibitor workflow (lead capture)

> Test the exhibitor account in a **different browser** or an **Incognito window** so the Admin session remains active.

#### Test 8: First exhibitor sign-in
1. In an Incognito window, open `http://localhost:8000/login`.
2. Enter the **Username** and **Password** from Test 5, then click **Log in**.

**Expected result:**
- The exhibitor **Dashboard** opens and greets Rakesh Sharma.
- The event and stall appear at the top: *Build India Expo 2026 · Stall A-12*.
- The bottom navigation has four tabs: Home, Capture, My visitors, and Account.

#### Test 9: Save the first lead (main test)
1. Click **Capture** or **+ Capture a new lead**.
2. Enter:
   - Name: `Ramesh Patel`
   - Company name: `Patel Agro`
   - Mobile no.: **your WhatsApp number**
   - Comment: `I need a quote for a 5 HP pump.`
3. Click **Save lead**.

**Expected result:**
- The **Lead saved** page opens and displays a reference number, such as **`EXP-BIE26-000001`**.
- Within 5 to 30 seconds, you receive a WhatsApp thank-you message containing the visitor's name (Ramesh Patel) and company name (Sharma Pumps Pvt Ltd).
- Click **View lead**. The lead details appear, and the **WhatsApp thank-you** panel below shows the **Sent** status.

**If the status remains "Queued":** Terminal 2 (`queue:work`) is not running. Start it to process the message.

#### Test 10: Check required fields
1. Open **Capture**, leave **Company name** blank, enter a mobile number, and click Save.
2. Enter a company name, leave **Mobile no.** blank, and click Save.
3. Enter only company `Gupta Traders` and a new mobile number. Leave Name and Comment blank, then click Save.

**Expected result:**
- Step 1 shows the "Company name is required" error.
- Step 2 shows a mobile number error.
- Step 3 saves the lead. The list shows "Gupta Traders" where the name would normally appear, and the WhatsApp message says "Hi there."

**Additional check:** enter an invalid mobile number such as `12345`. An error should appear.

#### Test 11: Check for duplicates
1. In a new lead, enter the same mobile number used in Test 9 and move focus away from the mobile field.

**Expected result:**
- A yellow panel appears with **"This visitor is already a lead at this event"** and the existing lead's details.
- **Open existing** opens the previous lead.
- If you check **Save anyway** and save, the new lead is saved with a "Duplicate of …" tag.

#### Test 12: Record a voice note
1. In a new lead, enter Company and Mobile.
2. In **Voice notes**, check **Visitor consent taken**.
3. Click **Record** (the browser asks for microphone access; click Allow). Speak for 5 to 10 seconds, then click **Stop**.
4. Play the recording, then save the lead.

**Expected result:** the lead page displays the recording under **Voice notes**, and it plays. Recording does not start unless consent is checked.

#### Test 13: Scan a visiting card (OCR)
1. In a new lead, click **Upload photo** and choose a clear visiting-card photo. If the laptop has a webcam, you can also use **Live camera**.
2. Wait a few seconds while the card is read ("Reading card…").

**Expected result:**
- Name, Company, and Mobile are filled in automatically. Review them, then save.
- The lead page displays the card photo and shows **V-Card scan** as the source.

**Note:** this requires `GEMINI_API_KEY` in `.env`. Without the key, the card photo is saved, but you must enter the fields manually. You can change the engine under Admin → **Settings**.

#### Test 14: View leads, edit, and add a follow-up
1. Open **My visitors**. All leads appear. Enter `Patel` in the search box to filter the list.
2. Open Ramesh Patel's lead, then click **Edit**. Change **Lead status** to *Interested* and save.
3. On the lead page, enter a note under **Follow-ups** (for example, "Call tomorrow") and click **Add follow-up**.

**Expected result:** the status shows *Interested* and the follow-up note appears in the list.

#### Test 15: Export the exhibitor's leads to Excel
1. In **My visitors**, click **Export Excel**.

**Expected result:** an `.xlsx` file downloads. It contains **only Sharma Pumps'** leads, displays the full mobile number (for example, `+919825012345`), and includes the reference number.

---

### Part C: Review data as Admin

Return to the Admin browser window.

#### Test 16: Dashboard and visitor leads
1. Open **Dashboard**. Check the total leads, Today count, "Leads per day" chart, Top exhibitors, and Latest leads.
2. Open **Visitor leads**. Leads from all exhibitors appear in one place. Filter by exhibitor or event.
3. Open a lead. Check its details, voice note, and WhatsApp status.

#### Test 17: WhatsApp message history
1. Under **Messages**, open **Message history**.

**Expected result:**
- Each saved lead has a row, and the status counts appear at the top.
- With Mart2Meta, the status remains at **Sent** because Mart2Meta does not send delivered/read updates.
- If a message is **Failed**, open **Error** to read the reason, then click **Retry**.

#### Test 18: Reports and Admin export
1. Open **Reports** and check the event-by-event and exhibitor-by-exhibitor tables.
2. Click **Export Excel**. The file should download immediately.

**Expected result:** the Excel file contains leads from **all** exhibitors and includes an "Exhibitor" column. The **Download Excel** page shows the export record (who created it, when, and how many rows).

#### Test 19: Turn off WhatsApp globally
1. Open **Settings**, clear **Send WhatsApp thank-you messages**, and click **Save settings**.
2. Save a new lead in the exhibitor window.
3. Open **Message history**.

**Expected result:**
- The lead is saved, but no message is sent.
- The message history shows **Skipped**, with reason "Globally Disabled."

**After the test, re-enable the setting.**

#### Test 20: Turn off WhatsApp for one exhibitor
1. Open **Companies**, select Sharma Pumps, and click its **WhatsApp** button. Select **Disabled**, then click **Save WhatsApp settings**.
2. Save a lead for that exhibitor.

**Expected result:** the message status is **Skipped**, with reason "Exhibitor Disabled." Then restore **Default account** mode.

#### Test 21: Activity history
1. Under **Setup & access**, open **Activity history**.

**Expected result:** logins, failed password attempts, exhibitor creation, login generation, exports, and other activity appear with the time and IP address.

#### Test 21b: Create an admin user (team member)
1. Under **Setup & access**, open **Admin users**.
2. In the **Add an admin** form on the right, enter full name `Neha Joshi`, username `neha`, and email `neha@example.com`. A password is pre-filled, for example `Tulip@3344`, or enter your own.
3. Click **Create admin**.
4. A green "✓ Login is ready" message appears. Click **Copy login details** to send them to Neha.
5. In an Incognito window, sign in as `neha` using that password.
6. To change Neha's password, open **Set a new password for Neha Joshi** on her card, enter a new password, and click **Save new password**.

**Expected result:**
- Neha can access the full Admin panel.
- Neha's actions appear under her name in Activity history.
- Clicking **Deactivate** signs Neha out.
- You cannot deactivate or delete your own account. Change your password under **Security & password**.

---

### Part D: Security tests

#### Test 22: Verify that exhibitors cannot view one another's data
1. As Admin, create a second exhibitor, **Verma Steels**, with a login as in Test 5. Assign it stall **B-5** at the same event as in Test 6.
2. In another browser, sign in as Verma Steels.
3. Open **My visitors**. No Sharma Pumps leads should appear.
4. Copy the URL of a Sharma Pumps lead (for example, `http://localhost:8000/exhibitor/leads/1`) and open it in the Verma Steels browser.
5. As Verma Steels, open `http://localhost:8000/admin`.

**Expected result:**
- Step 4 shows **"Page not found" (404)**.
- Step 5 shows **"Access denied" (403)**.

#### Test 23: Deactivate an exhibitor
1. In Admin, open the Sharma Pumps page and click **Deactivate**.
2. Refresh any page in the Sharma Pumps browser.

**Expected result:** the exhibitor is signed out immediately and cannot sign in again. Click **Activate** to restore access.

---

## 7. When does the "Security check" page appear?

It appears before sensitive actions such as deleting an event, exhibitor, lead, stall, category, WhatsApp account/template, admin user, or voice note. The page asks for **your own login password**, not someone else's. After confirmation, you return to the original page and must click the **Delete** button again. The confirmation remains valid for 15 minutes.

## 8. What happens when a lead is saved?

```
Click Save lead
   │
   ├─ 1. Check that company and mobile are present and the mobile number is valid
   ├─ 2. Check that the exhibitor belongs to this event/stall
   ├─ 3. Normalize the mobile number (98250 12345 → +919825012345)
   ├─ 4. Create a reference number: EXP-BIE26-000001 (separate counter per event)
   ├─ 5. Save card photos and voice notes to private storage
   ├─ 6. Save the lead to the database and show the "Lead saved" page
   │
   └─ 7. Send WhatsApp in the background queue:
         a. Is the global WhatsApp switch on?       No → Skipped (Globally disabled)
         b. Is this exhibitor's mode Disabled?      Yes → Skipped (Exhibitor disabled)
         c. Which account? Default or exhibitor's own
         d. Which template? Override or account default
         e. Send the message → Sent
            On failure, retry after 1, 5, and 15 minutes, then mark Failed
```

## 9. Common problems and solutions

| Problem | Cause | Solution |
|---|---|---|
| Exhibitor sees "No active event" | The event is not Active, no stall is assigned, or the stall is inactive | Set the event to **Active** and add a stall on the exhibitor page |
| WhatsApp status remains "Queued" | `queue:work` is not running | Run `php artisan queue:work` in Terminal 2 (use a cron job on a live server) |
| WhatsApp message is "Failed" with a template error | The template name or language does not match Mart2Meta | In Message templates, match the approved template name and language |
| "Skipped: No Template" | The account has no default template, or its template is inactive | In Message templates, set a template to **Default** and **Active** |
| Record or camera button does not work | The browser is not using HTTPS or localhost, or permission was denied | Use `localhost` on a laptop or the live HTTPS site. Allow microphone/camera access in the browser. |
| Card scan does not fill in fields | The OCR key is missing | Set `GEMINI_API_KEY` in `.env`, or enter the fields manually |
| The design is broken or has no styling | CSS has not been built | Run `npm run build` |
| Sign-in fails with "try again in …" | Five failed password attempts triggered a lockout | Wait for the lockout to expire (1, 5, 15, then 60 minutes) |
| Admin password is forgotten | N/A | Use **Forgot your password?** on the login page to request an email link (if mail is configured), or ask another Super Admin |

## 10. Final checklist

- [ ] Test 1: Admin sign-in
- [ ] Test 3: WhatsApp test message received
- [ ] Tests 4–7: event, exhibitor and login, stall, password change
- [ ] Test 8: exhibitor sign-in and password change
- [ ] Test 9: lead saved and WhatsApp message received
- [ ] Test 10: company/mobile required; name/comment optional
- [ ] Test 11: duplicate warning
- [ ] Test 12: voice note
- [ ] Test 13: card scan
- [ ] Tests 14–15: edit, follow-up, exhibitor export
- [ ] Tests 16–21b: Admin dashboard, message history, reports, export, switches, activity, admin user
- [ ] Tests 22–23: security (no cross-exhibitor data access, deactivation)

## 11. Automated tests (developers)

In addition to the manual tests above, the project includes an automated test suite. Run it with:

```
php artisan test
```

All tests should pass. The suite does **not** use your real database. It uses a separate temporary database and does not send real WhatsApp messages.
