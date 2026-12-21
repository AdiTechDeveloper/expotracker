# ExpoTrack: Pura flow aur testing guide (shuru se)

Is guide me ek example ke saath shuru se aakhir tak dikhaya gaya hai ki system kaise chalta hai aur use step-by-step kaise test karna hai. Har step me likha hai **kya karna hai** aur **kya hona chahiye**. Agar result alag aaye, to wo bug hai: us step ka number aur screenshot note kar lein.

---

## 1. ExpoTrack kya hai? (ek line me)

Exhibition me har company ke stall par visitor aate hain. ExpoTrack se stall wala visitor ki details **mobile par 10 second me save** karta hai. Save hote hi visitor ko **WhatsApp par thank-you message** chala jaata hai. Organiser (Super Admin) sab events, companies aur leads ek jagah dekhta hai.

## 2. Kaun kya karta hai

| Kaun | Kahan login karta hai | Kya karta hai |
|---|---|---|
| **Super Admin** (organiser, yaani aap) | `/login`, phir `/admin` | Events banata hai, exhibitors (companies) banata hai, unhe stall deta hai, login deta hai, WhatsApp set karta hai, saare leads, reports aur Excel dekhta hai |
| **Admin users** (aapki team ke log) | Same, `/admin` | Ye bhi **Super Admin** hi hote hain, jaise aapka office staff ya manager. Inke paas bhi poori access hoti hai. Har insaan ka apna alag login hota hai, taaki Activity log me pata chale kisne kya kiya. Kisi ko hatana ho to uska login band (Deactivate) kar sakte hain, aapka apna login safe rehta hai |
| **Exhibitor** (stall wali company) | `/login`, phir `/exhibitor` (mobile par) | Apne stall par aaye visitors ki lead save karta hai, voice note record karta hai, apne leads dekhta hai |
| **Visitor** | Login nahi karta | Bas WhatsApp par thank-you message paata hai |

> Ek exhibitor ko **sirf apne** leads dikhte hain. Dusri company ka data wo kisi bhi tarah nahi dekh sakta.

## 3. Pura flow ek nazar me

```
 SUPER ADMIN                                   EXHIBITOR (mobile)                 VISITOR
 ───────────                                   ──────────────────                 ───────
 1. Event banaya (Active)
 2. Exhibitor (company) banaya
 3. Exhibitor ko event me stall diya
 4. Exhibitor ka login generate kiya  ───────► 5. Login + naya password set
 (WhatsApp account pehle se ready)            6. New lead:
                                                 Company + Mobile (zaroori)
                                                 Name + Comment (optional)
                                                 Voice note (optional)
                                              7. Save lead ──► Ref no. milta hai
                                                     │
                                                     └──(background queue)──► 8. WhatsApp thank-you
 9. Dashboard / Leads / Reports / Excel me
    sab dikhta hai, WhatsApp ka status bhi
```

## 4. Example data (is guide me yahi use karenge)

| Cheez | Example value |
|---|---|
| Event | **Build India Expo 2026**, code **`BIE26`**, status **Active**, aaj ki date shamil ho |
| Exhibitor (company) | **Sharma Pumps Pvt Ltd**, contact person **Rakesh Sharma**, mobile **98765 00001** |
| Stall | **A-12**, Hall **Hall 1** |
| Visitor (lead) | Name **Ramesh Patel**, Company **Patel Agro**, Mobile **aapka apna WhatsApp number**, Comment "*5 HP pump ka rate chahiye*" |
| Doosra exhibitor (security test ke liye) | **Verma Steels**, stall **B-5** |

> Visitor ke mobile me **apna khud ka WhatsApp number** daalein, taaki thank-you message aapke phone par aaye aur aap check kar sakein.

---

## 5. Test se pehle ek baar ki tayari

### 5.1 `.env` me super admin

`.env` file me ye bharein (apna email aur ek strong password):

```
SUPER_ADMIN_USERNAME=superadmin
SUPER_ADMIN_EMAIL=aapka-email@example.com
SUPER_ADMIN_PASSWORD=Expo@Admin2026!
```

Password kam se kam 8 characters ka ho, aur usme letters aur numbers dono hon (jaise `Mango@4821`).

### 5.2 Install command (sirf ek baar)

Project folder me terminal kholkar chalayein:

```
php artisan expotrack:install
```

**Kya hona chahiye:** ye lines dikhein:
- `Super admin created: …`
- default WhatsApp account ke baare me `…already exists` ya `…created`
- `ExpoTrack is installed.`

### 5.3 Teen terminal chalu rakhein (testing ke dauran)

| Terminal | Command | Kaam |
|---|---|---|
| 1 | `php artisan serve` | Website chalata hai: `http://localhost:8000` |
| 2 | `php artisan queue:work` | **WhatsApp message bhejta hai.** Ye band ho to message "Queued" pe atka rahega |
| 3 | `npm run build` (ek baar) ya `npm run dev` (chalu rakhein) | Design (CSS/JS) banata hai |

> **Camera aur mic:** browser sirf `localhost` ya **HTTPS** par camera aur mic deta hai. Isliye local testing **laptop ke browser** (Chrome) me karein, webcam aur mic ke saath. Phone par asli test HTTPS wali live site par hoga.

---

## 6. Step-by-step testing

### Part A: Super Admin setup

#### Test 1: Super admin login
1. Browser me `http://localhost:8000/login` kholein.
2. **Username or email** me `superadmin`, aur **Password** me `.env` wala password daal kar **Log in** dabayein.

**Kya hona chahiye:** Admin **Dashboard** khule (left side menu me Events, Exhibitors, Leads waghera). Abhi sab numbers 0 honge.

**Extra check:** galat password 5 baar daalein. 5th galti ke baad account kuch der ke liye lock ho jayega (pehli baar 1 minute) aur "try again" jaisa message aayega.

#### Test 2: 2FA (optional)
1. Left menu me neeche **Security & password** kholein.
2. **Set up two-factor authentication** dabayein. Agar "Security check" page aaye to **apna hi login password** daalein.
3. Google Authenticator se QR scan karein, 6-digit code daalein, phir **Confirm and turn on** dabayein.
4. Logout karke dobara login karein.

**Kya hona chahiye:** login me password ke baad 6-digit code maanga jaye. **Turn off** se 2FA band bhi ho sakta hai. Ye step chhod bhi sakte hain, 2FA optional hai.

#### Test 3: WhatsApp account check karna
1. Menu me **WhatsApp accounts** kholein. Ek "Default (Mart2Meta)" account dikhega.
2. Uspe **Manage** dabayein, phir upar **Test connection** dabayein.
3. Right side **Send test message** me apna mobile number daalein, phir **Send test** dabayein.

**Kya hona chahiye:**
- Test connection par hara (green) message aaye: "Connection OK…".
- Send test par "Test message sent…" aaye, aur **aapke WhatsApp par message aaye**. Message me naam ki jagah "Priya" aur company ki jagah "Acme Industries" sample values hongi.

**Agar fail ho:** error message padhein. Aksar ye wajah hoti hai:
- template ka naam ya language galat hai (Mart2Meta panel me jo approved hai, wahi hona chahiye)
- token galat hai

Template theek karne ke liye **WhatsApp templates** me jaayein.

#### Test 4: Event banana
1. **Events**, phir **+ New event** kholein.
2. Ye bharein:
   - Event name: `Build India Expo 2026`
   - Short code: `BIE26`
   - **Status: Active**
   - Start date: aaj se 1 din pehle
   - End date: aaj se 2 din baad
3. **Create event** dabayein.

**Kya hona chahiye:** event ka page khule aur status **Active** dikhe.

> ⚠️ **Zaroori:** lead sirf **Active** event me save hoti hai. Draft, Completed ya Archived event me exhibitor ko "No active event" dikhega.

#### Test 5: Exhibitor (company) banana
1. **Exhibitors**, phir **+ New exhibitor** kholein.
2. Company name `Sharma Pumps Pvt Ltd`, Contact person `Rakesh Sharma`, Mobile `9876500001` bharein.
3. Neeche **Login for this exhibitor** box me:
   - **Create login now** tick rehne dein.
   - **Username** khaali chhod sakte hain. Company ke naam se apne aap ban jayega, jaise `sharmapumps123`. Ya apna likhein, jaise `sharma.pumps`.
   - **Password** pehle se bhara hota hai, jaise `Mango@4821`. Chahe to wahi rakhein, khud ka likhein, ya **New** dabakar naya lein. Password me kam se kam 8 characters hon, letters aur numbers dono.
4. **Create exhibitor** dabayein.

**Kya hona chahiye:** exhibitor ka page khule, aur upar hara box dikhe: **"✓ Login is ready"**, jisme Website, Username aur Password hon. Saath me do buttons:
- **Copy login details**: teeno cheezein copy ho jaati hain, kahin bhi paste kar sakte hain.
- **Send on WhatsApp**: exhibitor ke mobile par WhatsApp khulta hai, message pehle se likha hota hai, bas Send dabana hai.

> Ye box **sirf ek baar** dikhta hai. Password bhool jayein to Test 7 se naya set kar sakte hain.

#### Test 6: Exhibitor ko stall dena
1. Usi exhibitor page par neeche **Events & stalls** section me jaayein.
2. Add to event: `Build India Expo 2026`, Stall no. `A-12`, Hall / zone `Hall 1` bharein.
3. **Add** dabayein.

**Kya hona chahiye:** table me ek row aaye: Build India Expo 2026 · A-12.

**Extra check:** isi event me kisi doosre exhibitor ko bhi `A-12` dene ki koshish karein. Error aana chahiye, kyunki ek event me ek stall number ek hi company ka ho sakta hai.

#### Test 7: Exhibitor ka password badalna (ya baad me login banana)
Jab exhibitor password bhool jaye, ya Test 5 me login nahi banaya tha:
1. Exhibitor page par right side **Login** box kholein.
2. **Username** pehle se bhara hota hai. **New password** box me naya password likhein (ya pehle se bhara hua rakhein).
3. **Save new password** (ya pehli baar ho to **Create login**) dabayein.

**Kya hona chahiye:**
- Upar wahi hara **"✓ Login is ready"** box aaye, naye password ke saath.
- Purana password turant band ho jaye.
- Koi extra "password confirm" page nahi aata.

**Optional:** "Ask them to choose their own password at first login" tick karne par exhibitor ko pehle login par apna password khud banana padega. Default me ye off hai.

---

### Part B: Exhibitor ka kaam (lead capture)

> Exhibitor ka test **doosre browser** ya **Incognito window** me karein, taaki admin login bhi chalu rahe.

#### Test 8: Exhibitor pehla login
1. Incognito me `http://localhost:8000/login` kholein.
2. Test 5 wala **Username** aur **Password** daalein, phir **Log in** dabayein.

**Kya hona chahiye:**
- Exhibitor **Dashboard** khule: "Hello, Rakesh Sharma".
- Upar event aur stall dikhe: *Build India Expo 2026 · Stall A-12*.
- Neeche 4 tabs hon: Home, New lead, My leads, Account.

#### Test 9: Pehli lead save karna (main test)
1. **New lead** (ya **+ Capture a new lead**) dabayein.
2. Ye bharein:
   - Name: `Ramesh Patel`
   - Company name: `Patel Agro`
   - Mobile no.: **apna WhatsApp number**
   - Comment: `5 HP pump ka rate chahiye`
3. **Save lead** dabayein.

**Kya hona chahiye:**
- "**Lead saved**" page khule, aur ek reference number dikhe, jaise **`EXP-BIE26-000001`**.
- 5 se 30 second me **aapke WhatsApp par thank-you message** aaye, jisme visitor ka naam (Ramesh Patel) aur company ka naam (Sharma Pumps Pvt Ltd) ho.
- **View lead** dabane par lead ki details aur neeche **WhatsApp thank-you** box me status **Sent** dikhe.

**Agar status "Queued" hi rahe:** Terminal 2 (`queue:work`) chalu nahi hai. Use chalu karein, message chala jayega.

#### Test 10: Zaroori fields ka check
1. New lead kholein, **Company name khaali** chhodein, mobile bharein, phir Save dabayein.
2. Ab company bharein aur **mobile khaali** chhodkar Save dabayein.
3. Ab sirf Company `Gupta Traders` aur ek naya Mobile bharein. Name aur Comment **khaali** chhodein, phir Save dabayein.

**Kya hona chahiye:**
- Step 1 me "Company name is required" error aaye.
- Step 2 me mobile ka error aaye.
- Step 3 me lead **save ho jaye**. List me naam ki jagah company ka naam "Gupta Traders" dikhe, aur WhatsApp message me "Hi there" jayega.

**Extra check:** mobile me `12345` jaisa galat number daalein. Error aana chahiye.

#### Test 11: Duplicate check
1. New lead me wahi mobile number daalein jo Test 9 me daala tha, aur mobile box se bahar click karein.

**Kya hona chahiye:**
- Peela (yellow) box aaye: "**This visitor is already a lead at this event**", saath me purani lead ki details.
- **Open existing** se purani lead khulti hai.
- **Save anyway** tick karke save karein to nayi lead "Duplicate of …" tag ke saath save hogi.

#### Test 12: Voice note
1. New lead me Company aur Mobile bharein.
2. **Voice notes** section me **Visitor consent taken** tick karein.
3. **Record** dabayein (browser mic ki permission maangega, Allow karein). 5 to 10 second bolein, phir **Stop** dabayein.
4. Recording play karke sunein, phir Save karein.

**Kya hona chahiye:** lead page par **Voice notes** me recording dikhe aur play ho. Consent tick kiye bina Record button kaam nahi karega.

#### Test 13: Visiting card scan (OCR)
1. New lead me **Upload photo** dabayein aur kisi visiting card ki saaf photo chunein. Laptop par webcam ho to **Live camera** bhi use kar sakte hain.
2. Kuch second rukein ("Reading card…").

**Kya hona chahiye:**
- Name, Company aur Mobile apne aap bhar jayein. Check karke Save karein.
- Lead page par card ki photo dikhe, aur source **V-Card scan** ho.

**Note:** iske liye `.env` me `GEMINI_API_KEY` chahiye. Key na ho to card ki photo save ho jayegi, par fields haath se bharne padenge. Engine Admin → **Settings** me badal sakte hain.

#### Test 14: My leads, edit aur follow-up
1. **My leads** kholein. Saari leads dikhengi, aur search box me `Patel` likhne par filter hongi.
2. Ramesh Patel ki lead kholein, phir **Edit**. **Lead status** ko *Interested* karein aur Save karein.
3. Lead page par **Follow-ups** me ek note likhein (jaise "Kal call karna hai") aur **Add follow-up** dabayein.

**Kya hona chahiye:** status *Interested* dikhe aur follow-up note list me aaye.

#### Test 15: Exhibitor ka Excel export
1. **My leads** me **Export Excel** dabayein.

**Kya hona chahiye:** ek `.xlsx` file download ho. Usme **sirf Sharma Pumps ke** leads hon, mobile poora dikhe (jaise `+919825012345`), aur reference number bhi ho.

---

### Part C: Admin me sab dekhna

Admin wali window me wapas jaayein.

#### Test 16: Dashboard aur leads
1. **Dashboard** kholein. Total leads, Today, "Leads per day" ka chart, Top exhibitors aur Latest leads dikhne chahiye.
2. **Leads** kholein. Saari leads, har exhibitor ki, ek jagah. Exhibitor ya event se filter karke dekhein.
3. Koi lead kholein. Wahi details, voice note aur WhatsApp status dikhe.

#### Test 17: WhatsApp message log
1. **WhatsApp messages** kholein.

**Kya hona chahiye:**
- Har saved lead ki ek row ho, aur upar status ke counts hon.
- Mart2Meta me status **Sent** tak hi jaata hai, kyunki Mart2Meta delivered/read status wapas nahi bhejta.
- Agar koi **Failed** ho, to "Error" kholkar wajah padhein aur **Retry** dabayein.

#### Test 18: Reports aur admin export
1. **Reports** kholein: event-wise aur exhibitor-wise table.
2. **Export Excel** dabayein. File seedha download ho jayegi.

**Kya hona chahiye:** Excel me **saare** exhibitors ke leads hon, aur ek "Exhibitor" column ho. **Exports** page par ye export record dikhe (kisne, kab, kitni rows).

#### Test 19: WhatsApp switch off karke dekhna
1. **Settings** kholein, **Send WhatsApp thank-you messages** ka tick hatayein, aur **Save settings** dabayein.
2. Exhibitor window se ek nayi lead save karein.
3. **WhatsApp messages** me dekhein.

**Kya hona chahiye:**
- Lead save ho jaye, par message na jaye.
- Log me status **Skipped**, aur reason "Globally Disabled" ho.

**Test ke baad Settings me tick wapas laga dein.**

#### Test 20: Sirf ek exhibitor ke liye WhatsApp band karna
1. **Exhibitors**, phir Sharma Pumps, phir **WhatsApp** button. Mode **Disabled** chunein aur **Save WhatsApp settings** dabayein.
2. Uski ek lead save karein.

**Kya hona chahiye:** status **Skipped**, reason "Exhibitor Disabled". Phir mode wapas **Default account** kar dein.

#### Test 21: Activity log
1. **Activity log** kholein.

**Kya hona chahiye:** logins, galat password ki koshishein, exhibitor banana, login generate karna, exports waghera sab record hon, time aur IP ke saath.

#### Test 21b: Admin user banana (team member)
1. Menu me **Admin users** kholein.
2. Right side **Add an admin** form me Full name `Neha Joshi`, Username `neha`, Email `neha@example.com` bharein. Password pehle se bhara hai, jaise `Tulip@3344`, ya apna likhein.
3. **Create admin** dabayein.
4. Hara box "✓ Login is ready" aayega. **Copy login details** dabakar Neha ko bhej dein.
5. Incognito window me `neha` aur wo password daal kar login karein.
6. Neha ka password badalna ho to uske card me **Set a new password for Neha Joshi** kholein, naya password daalein aur **Save new password** dabayein.

**Kya hona chahiye:**
- Neha poora admin panel dekh paye.
- Activity log me Neha ke kaam uske naam se dikhein.
- **Deactivate** karne par Neha logout ho jaye.
- Aap apna khud ka account deactivate ya delete nahi kar sakte. Apna password menu ke **Security & password** se badalte hain.

---

### Part D: Security test (bahut zaroori)

#### Test 22: Ek exhibitor doosre ka data na dekh paye
1. Admin se doosra exhibitor **Verma Steels** login ke saath banayein (Test 5 jaise), aur use isi event me stall **B-5** dein (Test 6 jaise).
2. Ek aur browser me Verma Steels se login karein.
3. **My leads** kholein. Sharma Pumps ki koi lead **nahi** dikhni chahiye.
4. Sharma Pumps ki ek lead ka URL (jaise `http://localhost:8000/exhibitor/leads/1`) copy karke Verma Steels wale browser me kholein.
5. Verma Steels se `http://localhost:8000/admin` kholein.

**Kya hona chahiye:**
- Step 4 me **"Page not found" (404)** aaye.
- Step 5 me **"Access denied" (403)** aaye.

#### Test 23: Exhibitor ko band karna
1. Admin me Sharma Pumps ke page par **Deactivate** dabayein.
2. Sharma Pumps wale browser me koi bhi page refresh karein.

**Kya hona chahiye:** wo turant logout ho jaye aur dobara login na kar paye. Phir **Activate** karke wapas chalu kar dein.

---

## 7. "Security check" page kab aata hai?

Sirf **delete** jaise kaam par: event, exhibitor, lead, stall, category, WhatsApp account/template, admin user ya voice note delete karna. Is page par **aapka apna login password** maanga jaata hai, kisi aur ka nahi. Confirm karne ke baad aap wapas usi page par aate hain, aur wahi **Delete button dobara** dabana hota hai. 15 minute tak ye page dobara nahi aata.

## 7b. Ek lead save hone par peeche kya-kya hota hai

```
Save lead dabaya
   │
   ├─ 1. Check: company + mobile bhare hain? mobile sahi hai? (nahi to error)
   ├─ 2. Check: ye exhibitor isi event/stall ka hai? (dusre ka stall chuna to mana)
   ├─ 3. Mobile ko +91 format me save kiya (98250 12345 → +919825012345)
   ├─ 4. Reference no. bana: EXP-BIE26-000001 (har event ka alag counter)
   ├─ 5. Card photo / voice note private folder me save (bahar se koi link se nahi khol sakta)
   ├─ 6. Lead database me save → "Lead saved" page
   │
   └─ 7. Background (queue) me WhatsApp:
         a. WhatsApp global switch on hai?           nahi → Skipped (Globally disabled)
         b. Exhibitor ka mode Disabled to nahi?     hai  → Skipped (Exhibitor disabled)
         c. Kaunsa account? Default ya exhibitor ka apna
         d. Kaunsa template? Override ya account ka default
         e. Message bheja → Sent  (fail hua to 1, 5, 15 min baad retry → phir Failed)
```

## 8. Aam problems aur solution

| Problem | Wajah | Kya karein |
|---|---|---|
| Exhibitor ko "No active event" dikh raha hai | Event Active nahi hai, ya stall nahi diya, ya stall inactive hai | Event ka status **Active** karein, aur exhibitor page par stall add karein |
| WhatsApp status "Queued" pe atka hai | `queue:work` nahi chal raha | Terminal 2 me `php artisan queue:work` chalayein (live server par cron) |
| WhatsApp "Failed", error me template | Template ka naam ya language Mart2Meta se match nahi karta | WhatsApp templates me naam aur language ko approved template jaisa karein |
| "Skipped: No Template" | Account ka default template nahi hai ya inactive hai | WhatsApp templates me template ko **Default** aur **Active** karein |
| Record / camera button kaam nahi karta | Browser HTTPS ya localhost par nahi hai, ya permission nahi di | Laptop par `localhost` use karein, ya live HTTPS site. Browser me mic/camera ko **Allow** karein |
| Card scan se fields nahi bharte | OCR key nahi hai | `.env` me `GEMINI_API_KEY` daalein, ya fields haath se bharein |
| Design toota hua / bina style ke | CSS build nahi hua | `npm run build` chalayein |
| Login nahi ho raha, "try again in …" | 5 baar galat password se lockout | Thodi der rukein (1, 5, 15, 60 minute badhta jaata hai) |
| Admin password bhool gaye | n/a | Login page par "Forgot your password?" se email link (mail set ho to), ya doosre super admin se |

## 9. Final checklist

- [ ] Test 1: admin login
- [ ] Test 3: WhatsApp test message aaya
- [ ] Tests 4 to 7: event, exhibitor + login, stall, password badalna
- [ ] Test 8: exhibitor login + password change
- [ ] Test 9: lead save + WhatsApp message aaya
- [ ] Test 10: company/mobile zaroori, name/comment optional
- [ ] Test 11: duplicate warning
- [ ] Test 12: voice note
- [ ] Test 13: card scan
- [ ] Tests 14 to 15: edit, follow-up, exhibitor export
- [ ] Tests 16 to 21b: admin dashboard, log, reports, export, switches, activity, admin user
- [ ] Tests 22 to 23: security (doosre ka data nahi dikhta, deactivate)

## 10. Automatic tests (developer ke liye)

Upar wale manual tests ke alawa, code ke andar 94 automatic tests bhi hain. Unhe chalane ke liye:

```
php artisan test
```

Sab green (passed) hone chahiye. Ye tests aapka asli database **nahi** chhoote. Ye alag, temporary database par chalte hain aur WhatsApp ko asli message nahi bhejte.
