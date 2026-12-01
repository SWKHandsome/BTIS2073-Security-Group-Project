# BTIS2073 Project 选题记录：安全校园单点登录与门户系统（Secure Campus SSO & Student Portal）

> **参考题目文件**：`BTIS2073 Project.pdf`  
> **截止日期**：2026 年 12 月 23 日  
> **小组规模**：2–3 人  
> **系统名称**：Secure Campus SSO & Student Portal

---

## 1. 核心定位与目标（Introduction & Project Objective）

- **核心定位**：一个模拟校园内网门户（类似于学生选课 / 查成绩 / 下载资料的统一入口），重点把**“账号认证”**和**“访问控制”**做到位。
- **目标用户（Intended Users）**：
  1. **Student（学生）**：登录校园门户，查看个人资料、课程表、个人成绩单与校园公告。
  2. **Lecturer（讲师）**：登录校园门户，查看授课课程表、录入或修改自己所授课程的学生成绩、查看校园公告。
  3. **Admin（系统管理员）**：管理用户账号、封禁/解封异常账号、查看校园网安全监控面板与审计日志。

---

## 2. 业务功能（System Functions）

1. **统一登录与单点登录（SSO / Portal Login）**
   - 学生 / 讲师 / 管理员统一入口登录，支持强密码校验与双因素认证（2FA）。
   - 登录后可在各子模块（资料、课表、成绩、公告）间无缝通行，退出时统一销毁会话。
2. **学生与讲师门户功能**
   - 查看个人资料（含敏感个人信息保护）。
   - 查看课程表与校园公告。
   - 查看成绩单（学生仅可读自己成绩；讲师仅可管理自己任教课程的成绩）。
3. **管理员后台与安全监控面板**
   - 用户账号管理（创建、分配角色、封禁/解封异常账号）。
   - 校园网安全监控面板：实时查看异常登录告警、账户锁定状态及操作审计日志。

---

## 3. 安全措施与加密机制（Security Measures & Cryptography）

> 对应图片中记录的核心特性，并补充加密算法细节以便向讲师说明与撰写报告第 4、5 节：

### A. 身份认证与加密（Authentication & Encryption）
- **强密码策略**：注册与改密强制要求密码长度及复杂度（大小写字母、数字、特殊字符）。
- **密码哈希存储**：使用 `bcrypt` 或 `Argon2` 进行加盐哈希（Salted Hashing）存储，数据库不保存明文密码。
- **双因素认证（2FA）**：模拟校园邮箱一次性验证码（OTP）或 Google Authenticator 兼容的 `TOTP`。
- **敏感字段加密（建议补充）**：对数据库中的个人敏感资料（如身份证号/学籍证件号、联系电话）使用 `AES-256` 对称加密存储；若做 SSO Token/Ticket 校验，可使用 `HMAC-SHA256` 或 `JWT (RS256/HS256)` 签名防篡改。

### B. 防暴力破解与简单 IDS（Brute-Force Protection & Basic IDS）
- 同一账号或 IP 连续输错 **5 次**密码自动锁定账号（Account Lockout）。
- 触发锁定后自动生成**安全告警日志**，实时展示在管理员的**“校园网安全监控面板”**中，管理员可手动解封或封禁异常账号。

### C. 访问控制（RBAC & IDOR 防护）
- 基于角色的访问控制（**RBAC**）：严格区分 `Student`、`Lecturer`、`Admin` 三类角色权限。
- 防止越权访问（**IDOR 防护**）：
  - 学生仅能查看自己的成绩与资料（修改 URL 中的学号/成绩 ID 无法越权查看他人数据）。
  - 讲师仅能修改自己所授课程的成绩，不能修改其他讲师课程的数据。

### D. 会话安全与通用 Web 防护（Session & Web Security）
- 会话 Cookie 设置 `HttpOnly`、`Secure`、`SameSite` 属性，防止 XSS 窃取会话与 CSRF 跨站请求伪造。
- 支持**登录超时自动登出**（Idle Session Timeout）。
- 后端数据库查询全部使用参数化查询（Prepared Statements / ORM）防范 SQL 注入，前端输出转义防范 XSS。

---

## 4. 参考数据库表结构（Database Design）

- **`users`**：`id`, `user_code` (学号/工号), `email`, `password_hash`, `role` (`student` / `lecturer` / `admin`), `phone_encrypted`, `totp_secret`, `is_banned`, `failed_attempts`, `locked_until`, `created_at`
- **`courses`**：`id`, `course_code`, `course_name`, `lecturer_id`, `schedule_info`
- **`grades`**：`id`, `student_id`, `course_id`, `score`, `updated_by`, `updated_at`
- **`announcements`**：`id`, `title`, `content`, `posted_by`, `created_at`
- **`security_logs`**：`id`, `user_id`, `ip_address`, `event_type` (`LOGIN_SUCCESS` / `LOGIN_FAIL` / `ACCOUNT_LOCKED` / `UNAUTHORIZED_ACCESS` / `GRADE_UPDATED`), `detail`, `created_at`

---

## 5. 测试与演示要点（Testing & Results）

1. **数据库加密检查**：展示 `users` 表中密码为 `bcrypt`/`Argon2` 哈希值（以及敏感字段为 `AES-256` 密文）。
2. **2FA 登录演示**：输入正确账号密码后，必须通过模拟邮箱 OTP / TOTP 才能进入门户。
3. **防爆破 + IDS 告警演示**：连续输错 5 次密码触发自动锁定，切换管理员账号在“校园网安全监控面板”看到告警记录并演示解封/封禁。
4. **RBAC 与 IDOR 越权测试**：学生尝试访问他人成绩接口或讲师改分接口，返回 `403 Forbidden` 并记录告警日志。
5. **会话超时与 Cookie 安全检查**：浏览器 DevTools 检查 `HttpOnly`/`SameSite` 属性，以及超时自动登出。

---

## 6. 作业提交清单（来自 `BTIS2073 Project.pdf`）

- [ ] 取得讲师对该选题的批准（Lecturer's Approval）
- [ ] 可运行的系统 / Portal / Application
- [ ] GitHub 仓库链接（含完整源码与项目文件）
- [ ] Project Report（PDF 格式，命名：`GroupNumber_RepresentativeStudentID_BTIS2073_Project.pdf`）
- [ ] Presentation Slides（演示 PPT）
- [ ] Turnitin Similarity Report
