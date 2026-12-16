# PTM SaaS — সম্পূর্ণ User Guide

**প্রজেক্ট:** ptmsass (NeoIndex / আপনার company slug)  
**কার জন্য:** Superadmin, Company Admin, Employee, Client  
**Feedback কলাম:** UAT / training-এ মন্তব্য লিখতে — প্রিন্ট বা PDF-এ খালি ঘর রাখুন।

---

## শুরু করার আগে

| বিষয় | বিবরণ | Feedback |
|--------|--------|----------|
| Login URL | সবাই `https://your-domain/login` (লোকাল: `http://127.0.0.1:8000/login`) | |
| কোম্পানি slug | URL-এ ব্যবহার হয়, যেমন `neoindexai` | |
| চার ধরনের account | Superadmin (প্ল্যাটফর্ম), Company Admin, Employee, Client | |
| Search | Company Admin ও Employee topbar-এ **Ctrl+K** | |

### লগইনের পর কোথায় যাবেন

| Role | Default portal |
|------|----------------|
| Superadmin | `/superadmin/dashboard` |
| Company Admin | `/{slug}/admin/dashboard` |
| Employee | `/{slug}/dashboard` |
| Client | `/{slug}/client/dashboard` |

---

## ১. Superadmin (প্ল্যাটফর্ম মালিক)

**কাজের ধরন:** সব **company (tenant)** পরিচালনা; কোনো কোম্পানির ভিতরে সাধারণ member হিসেবে প্রজেক্ট চালায় না।

| # | এলাকা | কী manage করবেন | কীভাবে | Feedback |
|---|--------|-----------------|--------|----------|
| 1 | Dashboard | প্ল্যাটফর্ম ওভারভিউ | Sidebar → Dashboard | |
| 2 | Companies | কোম্পানি তৈরি, এডিট, suspend | Companies → Create / Edit / Toggle status | |
| 3 | SMTP | সব tenant-এর invite/mail | SMTP → settings + test | |
| 4 | Pusher | Live notification (toast) | Pusher → keys + test | |
| 5 | Users | সরাসরি tenant task নয় | Company তৈরির পর সেই company-র admin login ব্যবহার করে নিন | |

**নোট:** Tenant-level Roles / Security / Integrations Superadmin মেনুতে নেই বা লুকানো — কোম্পানি ভিতরের কাজ **Company Admin** দিয়ে।

---

## ২. Company Admin (ওয়ার্কস্পেস মালিক)

**Login:** `/{slug}/admin/...`  
**কাজ:** পুরো কোম্পানি — projects, members, roles, reports, settings।

### ২.১ Sidebar ও daily work

| # | মেনু | কী করে | কীভাবে manage | Feedback |
|---|------|--------|----------------|----------|
| 1 | Dashboard | প্রজেক্ট/analytics overview | Sidebar → Dashboard | |
| 2 | My Tasks | ব্যক্তিগত টাস্ক (Today/Upcoming/…) | My Tasks; drag due date; quick add | |
| 3 | Inbox | @mention, assign, comment notifications | Bell বা Inbox; Mark read | |
| 4 | Members | invite, deactivate, pending invites | Members → invite link; resend/revoke | |
| 5 | Roles | custom role + permission tick | Roles → New role → assign users | |
| 6 | Projects | board, list, calendar, Gantt, workload | Projects sidebar → open project | |
| 7 | Teams | টিম ওভারভিউ, members | Teams (permission `team.manage`) | |
| 8 | Insights / Portfolios / Goals | reporting & planning | Insights section (permission অনুযায়ী) | |

### ২.২ Settings (permission চাই)

| # | মেনু | কী করে | কীভাবে | Feedback |
|---|------|--------|--------|----------|
| 1 | Templates | reusable task templates | Settings → Templates → save → apply to project | |
| 2 | Forms | intake form (public link) | Forms → create → share `/f/{token}` | |
| 3 | Rules | simple automation | Rules → trigger task created/status → action | |
| 4 | Time | নিজের time log | Settings → Time (যদি `time.track`) | |
| 5 | Timesheets | employee time approve/reject | Timesheets → week filter → Approve | |
| 6 | Reports | task/time summary | Reports → filter by project | |
| 7 | Priorities | workspace priority labels | Priorities → add/reorder | |

**সীমিত admin:** Custom role দিলে শুধু tick করা মেনু দেখা যায় (`Roles` পেজ থেকে)।

### ২.৩ একটা Project manage (মূল কাজ)

| # | কাজ | কীভাবে | Feedback |
|---|-----|--------|----------|
| 1 | প্রজেক্ট তৈরি | Projects **+** বা Create | |
| 2 | টাস্ক | List/Board; task drawer; assignee, due, status | |
| 3 | Sections / custom fields | Project settings / columns | |
| 4 | Share (members) | Share → user → **Viewer / Commenter / Editor / Admin** | |
| 5 | Clients | Overview → Clients → **View / Collaborate / Contribute / Approve** | |
| 6 | Client access বদল | Client card-এ mode dropdown | |
| 7 | Multi-project task | Task panel → link to another project | |
| 8 | Import/Export CSV | Project menu (queued → Inbox) | |
| 9 | Milestones, messages, resources | Project tabs / settings | |

### ২.৪ Members ও Roles workflow

| ধাপ | কাজ | Feedback |
|-----|-----|----------|
| 1 | Members → invite (email + role) | |
| 2 | Invitee link থেকে password set | |
| 3 | Roles → employee/admin portal permissions | |
| 4 | User-কে এক বা একাধিক role assign | |

বিস্তারিত permission: `docs/PERMISSIONS_GUIDE.md` বা `PERMISSIONS_GUIDE_BN.md`

---

## ৩. Employee (টিম মেম্বার)

**Login:** `/{slug}/...` (**admin URL খুলবে না**)

### ৩.১ Sidebar

| # | মেনু | কী করে | কখন দেখা যায় | Feedback |
|---|------|--------|----------------|----------|
| 1 | Dashboard | assigned work overview | সবসময় | |
| 2 | My Tasks | আমার টাস্ক + personal task | সবসময় | |
| 3 | Inbox | notifications | সবসময় | |
| 4 | Invite members | teammate invite | `member.invite` permission | |
| 5 | Teams | টিম দেখা; Team Admin হলে manage | সবসময় (manage = team admin) | |
| 6 | Intake forms | public form manage | `form.manage` | |
| 7 | Time | timer, manual log, timesheet | `time.track` (default Employee role-এ) | |
| 8 | Projects | শুধু **member** প্রজেক্ট | sidebar list | |

### ৩.২ প্রজেক্টে কাজ

| Project role | আপনি যা করতে পারেন | Feedback |
|--------------|---------------------|----------|
| Viewer | টাস্ক দেখা; edit/comment নয় | |
| Commenter | দেখা + comment + file | |
| Editor | টাস্ক create/edit | |
| Admin | settings + members (প্রজেক্ট লেভেল) | |

| # | কাজ | কীভাবে | Feedback |
|---|-----|--------|----------|
| 1 | টাস্ক খোলা | Project list/board → row / drawer | |
| 2 | Status / comment | Panel বা inline | |
| 3 | Time log | Task panel → Time link বা sidebar Time | |
| 4 | নতুন প্রজেক্ট | `project.create` থাকলে sidebar **+** | |

**নোট:** Share থেকে সরানো হলেও **assigned** টাস্ক My Tasks-এ থাকতে পারে; পুরো board নাও।

### ৩.৩ Team Admin (employee)

| কাজ | কোথায় | Feedback |
|-----|--------|----------|
| Team name/description | `/{slug}/teams/{team}` | |
| Member add/remove, role | same page | |
| অন্য টিম manage | না (policy) | |

---

## ৪. Client (গেস্ট / বাইরের collaborator)

**Login:** `/{slug}/client/...`  
**কাজ:** শুধু **যে প্রজেক্টে client হিসেবে যোগ** সেগুলো।

| # | এলাকা | কী করে | Feedback |
|---|--------|--------|----------|
| 1 | Dashboard | assigned projects summary | |
| 2 | Inbox | notifications | |
| 3 | Project | task list (beautified client view) | |

### Access mode (Admin Project → Clients থেকে set)

| Mode | দেখা | Comment/file | Edit/create task | Approve |
|------|------|--------------|------------------|---------|
| View | হ্যাঁ | না | না | না |
| Collaborate | হ্যাঁ | হ্যাঁ | না | না |
| Contribute | হ্যাঁ | হ্যাঁ | হ্যাঁ | না |
| Approve | হ্যাঁ | হ্যাঁ+ | contribute+ | হ্যাঁ |

| # | Client action | কীভাবে | Feedback |
|---|---------------|--------|----------|
| 1 | Comment | Project → task → comment (collaborate+) | |
| 2 | Attachment | collaborate+ | |
| 3 | Follow task | collaborate+ | |
| 4 | Status change | contribute+ (যদি policy allow) | |
| 5 | Approval decision | approve mode | |

Clients **Share** list-এ add করা যায় না — শুধু **Clients** অংশ।

---

## ৫. সবার জন্য common

| বিষয় | কীভাবে | Feedback |
|--------|--------|----------|
| Profile | Profile / account settings (auth routes) | |
| Logout | Sidebar নিচে | |
| @mention | Comment box-এ `@` → teammate | |
| Task followers | Task panel → follow | |
| Notifications email | queue থেকে; Superadmin SMTP সঠিক হতে হবে | |

---

## ৬. Role comparison (এক নজরে)

| Capability | Superadmin | Co. Admin | Employee | Client |
|------------|------------|-----------|----------|--------|
| Manage companies (platform) | হ্যাঁ | না | না | না |
| Admin portal `/{slug}/admin` | না* | হ্যাঁ | না | না |
| Employee portal | না* | না* | হ্যাঁ | না |
| Client portal | না | না | না | হ্যাঁ |
| Create company projects | না | হ্যাঁ (permission) | permission/project role | না |
| Manage Roles/Members | না | হ্যাঁ (permission) | invite only if ticked | না |
| Time tracking | না | হ্যাঁ (tick) | হ্যাঁ (default) | না |
| Timesheet review | না | হ্যাঁ (tick) | না | না |

\*আলাদা user account নিলে employee/admin হিসেবে ঢুকতে পারেন।

---

## ৭. সমস্যা হলে (quick checks)

| সমস্যা | চেক করুন | Feedback |
|---------|-----------|----------|
| 403 on admin | `role` must be `company_admin` | |
| Employee admin খুলতে পারে না | intentional — employee middleware | |
| প্রজেক্ট দেখা যায় না | Share-এ member আছে কিনা | |
| Client comment করতে পারে না | access mode = collaborate+ | |
| Mail/notification নেই | `.env`, queue worker, Superadmin SMTP/Pusher | |
| নতুন route কাজ করে না | `php artisan route:clear` & `view:clear` | |

---

## ৮. Training checklist (সব role)

| Role | কমপক্ষে ১বার করে দেখুন | Feedback |
|------|-------------------------|----------|
| Superadmin | ১ company create + SMTP test | |
| Company Admin | invite member, role tick, project share, client add | |
| Employee | my tasks, ১ project editor, time log | |
| Client | ১ project view/collaborate, comment | |

---

*সংস্করণ: codebase অনুযায়ী ptmsass। Permission বিস্তারিত: `PERMISSIONS_GUIDE`।*