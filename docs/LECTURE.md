# Digital Equb Presentation Documentation

**Project:** Digital Equb  
**Team:** Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe  
**Live site:** https://digitalequb.yegnarideservice.com  
**Presentation slides:** https://digitalequb.yegnarideservice.com/docs/lecture.html  
**PDF:** https://digitalequb.yegnarideservice.com/docs/Digital-Equb-Presentation.pdf  
**Stack:** HTML, CSS, JavaScript, PHP 8, SQLite

This document is the speaker script for the class presentation. Use the slides to present, and use these notes when the instructor asks why a rule exists.

---

## 1. Title and team

Digital Equb is a web system for a traditional Ethiopian rotating savings circle.

Team:

- Hikma Mustefa
- Dagmawi Lencho
- Biniam Selamu
- Yeyis Tsegaye
- Elroie Girma
- Henok Abebe

**Opening sentence:**  
We digitized Equb so identity, contribution, draw, and payout stay in one trusted record.

---

## 2. Problem statement

A paper or chat Equb usually fails in the same places:

1. Anyone can claim to be a member.
2. Payment screenshots are hard to check.
3. Draw results can be questioned.
4. Payout account numbers are sent in messages.
5. Members forget later contribution days.
6. The public website can show Equbs that are not real.
7. Admin work is slow on a phone.

**Presentation point:** the project is not only a website. It is a rule-based financial workflow.

---

## 3. Objectives

The system must:

- Verify a real person before creating an account.
- Let only verified members join an Equb.
- Record every contribution, fee, and payout.
- Draw one unpaid member per payout round.
- Pay the winner only to a saved CBE or Telebirr account.
- Keep the public site, member dashboard, and admin panel on the same data.

---

## 4. System overview

Digital Equb has three surfaces and one database.

| Surface | Who uses it | Main job |
| --- | --- | --- |
| Public website | Visitors | Explain the service and show real public Equbs |
| Member dashboard | Registered members | Join, pay, save payout account, follow draws |
| Super Admin | Administrator | Create Equbs, verify operations, spin, pay, report |

All three surfaces read the same SQLite database. That is why a member who joins in the app appears immediately in admin, and why a public Equb card comes from a real admin Equb.

---

## 5. Good logic used in the system

This is the section to emphasize for marks. Each rule exists to stop a real Equb problem.

### 5.1 Identity logic: Fayda + OTP + live face

Registration is not a normal name-and-password form.

1. The member enters a 16-digit Fayda FAN.
2. Fayda sends an OTP to the phone linked with that ID.
3. After OTP success, the member must pass a live camera check.
4. The browser asks the member to position the face, then blink or turn the head.
5. The server compares the live face with the Fayda photograph.
6. The match must be within the face-distance threshold of `0.52`.
7. The live frame and blink frame must be different, so a still photo cannot pass.
8. Only then can the member review the Fayda details and confirm the account.

**Why this logic is good:**  
OTP proves control of the linked phone. The live face check proves the person at the camera is the Fayda owner. A stolen FAN alone is not enough.

If the phone browser cannot open the live camera, the page asks for two camera photos: eyes open, then eyes closed. The server still requires two different frames and a face match.

### 5.2 Login logic: phone OTP, one session

Members log in with phone number and SMS OTP through GeezSMS. There is no member password to leak or reuse.

The system keeps one active session per account. If the same member logs in on another device, the older session is closed.

**Why this logic is good:**  
Equb money actions should belong to one current session, not several open browsers.

### 5.3 Join gate logic

A member cannot join an Equb unless all of these are true:

- The account is active.
- A CBE or Telebirr payout account is already saved.
- The Equb still has a free seat.
- The member is not already in that Equb.
- The member scrolled through the membership agreement and accepted it.
- The first contribution receipt is verified.

**Why this logic is good:**  
If a member is drawn later, admin already knows where to pay. The agreement is not a hidden checkbox; the member must read it first. A full Equb hides Add member so the circle cannot grow past its size.

### 5.4 Open-with-joined-members logic

If an Equb asked for 15 members and only 10 joined, admin can open it with those 10.

The system then:

- Sets the member count to the joined total.
- Recalculates the end date from that new total.
- Activates the Equb.
- Uses the joined count in later pot and payout calculations.

At least 2 joined members are required.

**Why this logic is good:**  
A real Equb should not stay blocked forever because a few seats stayed empty. The money math must follow the people who actually joined.

### 5.5 Contribution logic

- The first contribution is due on the day the member joins.
- Each member must pay one contribution per round.
- The number of rounds equals the Equb member count.
- Later due dates follow the Equb frequency: daily, weekly, bi-weekly, or monthly.
- When a later due date arrives, the member dashboard shows a pay popup.
- If the due date has passed, a late fee can be recorded.

**Why this logic is good:**  
The first payment proves the member is serious. Later popups stop members from missing a round. The round count matches the classic Equb rule: every member pays once for each payout turn.

### 5.6 Payment verification logic

Members pay to the admin CBE or Telebirr receiving account, then enter the receipt number.

Verify.ET checks the receipt. The system rejects the payment if:

- The money did not go to the Digital Equb receiving account.
- The receipt was already confirmed before.
- The Equb is already full, for a join payment.

**Why this logic is good:**  
A typed reference is not enough. The receipt must be real, unused, and paid to the correct account.

### 5.7 Draw logic

The spinner opens only when:

- The Equb is active.
- The payout date has arrived.
- The previous winner has already been paid.
- At least one member has not yet been drawn.

A member who was already drawn cannot be drawn again. Deleted members are not draw candidates.

The spinner can run automatically on the payout date, or admin can start it manually. After a draw, SMS notifies the Equb.

**Why this logic is good:**  
The next winner should not be drawn while the current winner is still unpaid. One member, one payout. The lock messages tell admin exactly why the spinner is closed.

### 5.8 Payout logic

When a winner is drawn:

- The member sees a congratulations ceremony with Go claim and Close.
- Admin sees the winner name, saved payout account, and Pay now.

Admin payout requires:

- The drawn member.
- A saved CBE or Telebirr account.
- A receipt reference number.
- Every member paid for the current round.
- Enough collected funds for the payout and commission.

The pot is:

`contribution amount × current member count`

Commission is taken from that pot. The winner receives:

`pot − commission`

The payout and commission are stored as separate successful transactions. A success popup confirms the payment. After that, the spinner stays locked until the next draw date.

**Why this logic is good:**  
Admin does not type a random amount or a random account. The system selects the drawn winner, uses the saved account, and refuses payout if the round is not fully collected.

### 5.9 Public ID logic

People see public codes, not raw database numbers:

- Member ID: `WCU` + 4 digits
- Equb ID: `WCU` + 6 digits
- Transaction ID: `WCU` + 8 letters or digits

**Why this logic is good:**  
Public codes are easier to read in a lecture or support call, and they do not expose the internal row number.

### 5.10 Delete logic

Admin can soft-delete a member. The member leaves the active list and Equb seats are freed. If the member has transactions, the financial history stays.

**Why this logic is good:**  
A savings system must not erase payment records just because an account is closed.

### 5.11 Website logic

Landing page sections are edited in Admin → Website Management. Public Equb cards come from real active Equbs, not from hardcoded sample cards.

**Why this logic is good:**  
Visitors see the same Equbs that admin is actually running.

---

## 6. Equb lifecycle for the demo

Walk this order in class:

1. Admin creates an Equb.
2. Member saves a payout account.
3. Member reads the agreement and joins with a verified receipt.
4. Equb opens when full, or admin opens it with the joined members.
5. Members pay later rounds when the due popup appears.
6. On payout day the spinner draws one winner.
7. Winner claims. Admin pays the saved account and records the receipt.
8. Spinner waits until the next payout date.
9. After every member has been drawn, the Equb can be completed.

---

## 7. Architecture

```
Browser
  Public pages, member app, Super Admin
        |
        v
PHP pages and API endpoints
        |
        +-- Fayda FAN and OTP
        +-- GeezSMS login OTP
        +-- Verify.ET receipts
        +-- Face match
        +-- Equb, draw, and payout rules
        +-- Website CMS
        |
        v
SQLite database
```

Important folders:

| Path | Role |
| --- | --- |
| `register.php` | Fayda registration and face check |
| `login.php` | Phone OTP login |
| `app/` | Member dashboard |
| `admin/` | Super Admin |
| `api/` | OTP, face check, draw, public site |
| `includes/platform.php` | Equb, draw, contribution, and payout rules |
| `includes/verifyet.php` | Payment verification and join agreement |
| `includes/face.php` | Face match and liveness checks |
| `data/` | Database, sessions, photos, uploads |

---

## 8. Security points

Say these without showing secrets, full FAN numbers, OTP codes, or full account numbers.

- API keys stay in server settings.
- CSRF tokens protect form and API posts.
- Admin passwords are stored as hashes.
- Session cookies are HTTP-only.
- FAN values are masked in admin views.
- Camera frames are used for the check and are not stored as video.
- Live HTTP visits redirect to HTTPS so the camera can open.
- Demo mode stays off.

---

## 9. Languages and mobile

The public site, member dashboard, and admin panel support English, Amharic, and Afaan Oromo.

On a phone, the admin and member dashboards keep the same actions as desktop: menu, tables, Equb tabs, and forms remain usable.

---

## 10. Suggested 8-minute presentation

1. **1 min.** Problem and Equb meaning.
2. **1 min.** Three surfaces, one database.
3. **1.5 min.** Registration logic: Fayda, OTP, live face.
4. **2 min.** Equb logic: join gate, contribution, draw lock, payout formula.
5. **1.5 min.** Live demo of landing page, register/login, and one admin Equb.
6. **1 min.** Security, team, and close.

Do not send a real OTP unless the instructor asks for a live registration.

---

## 11. Likely instructor questions

**Why not use only a password?**  
A password does not prove the person owns the Fayda identity. Phone OTP and a live face check do.

**Why save a payout account before joining?**  
The winner must already have a CBE or Telebirr destination when the draw happens.

**Why lock the spinner after a draw?**  
The current winner must be paid before the next round starts.

**Why can admin open an Equb before it is full?**  
A real group may start with the members who already joined. The count and money math then follow that joined total.

**Why keep records after delete?**  
Contributions and payouts are financial history. Soft delete removes access and keeps the ledger.

**How is the winner amount calculated?**  
Pot = contribution × member count. Winner amount = pot − commission.

---

## 12. Closing

Digital Equb keeps a community savings circle in one system. The important work is the logic: verify the person, verify the payment, draw one unpaid member, and pay only the saved account after the round is fully collected.

Team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe.
