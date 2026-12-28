# Digital Equb Lecture Notes

**Project:** Digital Equb  
**Team:** Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis, Elroi  
**Live site:** https://digitalequb.yegnarideservice.com  
**Stack:** HTML, CSS, JavaScript, PHP 8, SQLite

These notes are written for a classroom lecture. Open `docs/lecture.html` in a browser to present the same material as slides.

---

## 1. Opening

Digital Equb is a web platform for a traditional Ethiopian Equb, also called a rotating savings circle.

In a classic Equb:

1. A group of members agrees to contribute the same amount on a fixed schedule.
2. The collected money is paid out to one member in each round.
3. The circle continues until every member has received a payout.

Our system moves that process online. Members register with Fayda, join an Equb, pay contributions, and receive payouts. The Super Admin manages members, Equbs, draws, payments, the public website, and reports.

**Lecture goal:** explain the problem, the full member and admin flow, the architecture, and the security choices.

---

## 2. Problem

A paper or chat-based Equb has common problems:

- Member identity is hard to verify.
- Contribution records are scattered.
- Draw results can be disputed.
- Payout account details are shared in messages.
- Members miss later contribution days.
- The public website and the real Equb list can drift apart.
- Admin work is slow on a phone.

Digital Equb keeps one record of members, Equbs, contributions, draws, and payouts.

---

## 3. What the system does

### Public website

- Landing page content is controlled from Admin → Website Management.
- Visitors can read About, Equbs, services, contact, and map details.
- Active public Equbs come from real admin Equb records.

### Member registration

1. The member enters a 16-digit Fayda FAN.
2. Fayda sends an OTP to the phone linked with that ID.
3. After OTP verification, the member completes a live face check against the Fayda photograph.
4. The member reviews the Fayda details and confirms the account.

### Member login

- Members log in with phone number and SMS OTP.
- GeezSMS delivers the login OTP.
- One active session is kept per account.

### Member dashboard

- View joined Equbs, contributions, and payout status.
- Save a CBE or Telebirr payout account.
- Join an Equb only after saving a payout account and reading the membership agreement.
- Pay later contribution days when they become due.
- See a congratulations ceremony after being drawn.

### Super Admin

- Manage members, Equbs, transactions, paying accounts, and payout accounts.
- Create an Equb, open it when full, or open it with the members who already joined.
- Run the payout-date draw spinner.
- Pay the drawn winner to the saved CBE or Telebirr account.
- Edit landing page sections, language, agreement text, and API integrations.
- Export reports.

---

## 4. Equb lifecycle

Use this sequence during the lecture.

1. **Create.** Admin creates an Equb with contribution amount, frequency, member count, start date, and first payout date.
2. **Join.** Members join until the Equb is full. A member must have a saved payout account and must scroll through the agreement.
3. **Open.** If the Equb is full, it can activate. If it is not full, admin can open it with the joined members. The member count and calculations then use that joined total.
4. **Contribute.** The first contribution is due on joining. Later rounds create a pay popup when the contribution day arrives.
5. **Verify payment.** Contributions are checked through Verify.ET against CBE or Telebirr paying accounts.
6. **Draw.** On the payout date, the spinner can run automatically or be started by admin. The spinner stays locked while the current winner is unpaid. After payment, it stays locked until the next draw date.
7. **Payout.** Admin sees the drawn member, saved bank account, and Pay now. Admin enters the receipt reference and pays. A success popup confirms the payout.
8. **Repeat.** The circle continues until every member has been drawn, then the Equb can be completed.

---

## 5. Architecture

The project stays in one PHP application. There is no separate demo app.

```
Browser
  ├─ Public pages: index.php, login.php, register.php
  ├─ Member app: app/
  └─ Super Admin: admin/
        │
        ▼
PHP pages and api/ endpoints
        │
        ├─ includes/bootstrap.php
        ├─ includes/db.php          SQLite
        ├─ includes/fayda.php       Fayda FAN + OTP
        ├─ includes/geezsms.php     SMS OTP
        ├─ includes/verifyet.php    payment verification
        ├─ includes/face.php        face match
        ├─ includes/platform.php    Equb, draw, payout rules
        └─ includes/website.php     landing page CMS
        │
        ▼
data/digitalequb.sqlite
```

### Main folders

| Path | Role |
| --- | --- |
| `index.php` | Public landing page |
| `register.php` | Fayda registration and face check |
| `login.php` | Phone OTP login |
| `app/` | Member dashboard |
| `admin/` | Super Admin dashboard |
| `api/` | OTP, face check, draw, public site, session state |
| `includes/` | Shared PHP logic |
| `assets/` | Dashboard CSS/JS and face models |
| `data/` | SQLite database, sessions, photos, uploads |
| `docs/` | Lecture notes and slides |

### Public IDs

Internal database IDs stay numeric. People see public codes:

- Member ID: `WCU` + 4 digits, for example `WCU4412`
- Equb ID: `WCU` + 6 digits, for example `WCU672845`
- Transaction ID: `WCU` + 8 letters or digits

---

## 6. Technology choices

- **PHP** renders pages and protects business rules on the server.
- **SQLite** keeps the project portable for local work and cPanel hosting.
- **JavaScript** handles OTP forms, face capture, landing page behavior, and dashboard interactions.
- **face-api.js** detects the live face and blink or head-turn liveness in the browser.
- **Node.js matcher** on the server compares the live face with the Fayda photograph.
- **HTTPS** is required on the live site so the camera can open.
- **English, Amharic, and Afaan Oromo** are available in the public site, member app, and admin panel.

---

## 7. Security points for the lecture

Explain these without showing secrets, full FAN numbers, OTP codes, or full account numbers.

- Fayda, GeezSMS, and Verify.ET keys stay in server settings. They are not hardcoded in page JavaScript.
- CSRF tokens protect form and API posts.
- Passwords for admin are stored as hashes.
- Session cookies are HTTP-only.
- FAN values are masked in the admin member view.
- Camera frames are used for the face check and are not stored as video.
- A member with financial records is soft-deleted. The payment history stays.
- Live HTTP visits are redirected to HTTPS.
- Demo mode stays off. The lecture uses real application flows.

---

## 8. Suggested lecture demo

Keep the demo short. Do not send a real OTP unless the instructor asks for a live registration.

1. Open the landing page and switch language.
2. Show Register and explain FAN → OTP → face check → confirm.
3. Show Login and explain phone OTP.
4. Open Super Admin overview.
5. Open an Equb and walk through Edit, Spin, Payout, and Participants.
6. Show that a full Equb hides Add member.
7. Show Website Management and explain that landing page text is admin-controlled.
8. Show Reports or Transactions.

If a live member login is not available, use the admin screens and the architecture diagram.

---

## 9. Team

| Name | Role in the lecture |
| --- | --- |
| Hikma Mustefa | Project team member |
| Dagmawi Lencho | Project team member |
| Biniam Selamu | Project team member |
| Yeyis | Project team member |
| Elroi | Project team member |

Each project source file carries the same team line so the lecture materials and the code stay attributed to the group.

---

## 10. Closing points

- Digital Equb digitizes a familiar community savings practice.
- Identity, payment, draw, and payout stay in one system.
- Members use phone OTP and Fayda. Admin controls the circle.
- The same codebase serves the public site, member dashboard, and Super Admin.

**Questions to invite**

- Why verify Fayda and a live face before creating an account?
- Why must a payout account be saved before joining?
- Why lock the spinner until the current winner is paid?
- Why keep financial records after a member is deleted?
