# Secure Campus SSO & Student Portal 开发实现计划

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
> **执行提示**：建议通过 `superpowers:subagent-driven-development`（推荐）或 `superpowers:executing-plans` 按任务逐步实现，使用复选框（`- [ ]`）跟踪进度。

**目标（Goal）：** 基于 Laravel 12 构建全英文界面的 **Secure Campus SSO & Student Portal**，包含预分配 `@edu.my` 身份激活、`Argon2id` 密码哈希、`AES-256-GCM` 敏感字段加密、会话隔离的模拟校园邮箱 OTP 双因素认证、账号 5 次/5 分钟锁定 + IP 10 次/5 分钟锁定、基于 Policy 的 RBAC/IDOR 防护、数据库会话加固、Admin 账号签发/课程管理/公告/IDS 监控面板、`ui-ux-pro-max` 视觉规范以及完整的 PHPUnit 安全测试验证。

**架构（Architecture）：** 采用单系统统一门户 Laravel MVC 架构（方案 A），默认以 SQLite（`database/database.sqlite`）作为数据库。服务端数据库 Session 保存 `2fa_verified` 与 `last_activity`，配合 `HttpOnly` + `SameSite=Lax` Cookie；核心安全能力封装为独立 Service，分别负责 `AES-256-GCM` 字段加解密、防爆破锁定、OTP 签发与校验、账号激活、用户建档、课程选课同步以及结构化 IDS 审计日志；通过 Laravel Policies 与全局 `403` 异常处理器强制执行 RBAC/IDOR 并记录 `UNAUTHORIZED_ACCESS` 告警。

**技术栈（Tech Stack）：** PHP 8.5.11、Composer 2.10.3、Laravel 12、SQLite (PDO)、Blade + Tailwind CSS + Alpine.js（通过 Vite 本地打包，遵循 `ui-ux-pro-max` 设计系统）、PHPUnit 11。

**设计文档（Spec）：** [docs/superpowers/specs/2026-12-01-campus-portal-design.md](../specs/2026-12-01-campus-portal-design.md)

## 全局约束（Global Constraints）

- **运行环境：** PHP 8.2+（已验证本地为 `8.5.11`，包含 `openssl`、`pdo_sqlite`、`PASSWORD_ARGON2ID`）、Composer `2.10.3`，默认使用 SQLite（`php artisan serve` 无需额外启动外部数据库服务）。
- **界面语言：** 所有网页文案、表单校验提示、模拟 OTP 邮件、校园公告及种子教学数据必须使用**英文（`en`）**。
- **身份命名规范：** `S26xxx` ↔ `s26xxx@edu.my`（学生）、`LECxxx` ↔ `lecxxx@edu.my`（讲师）、`ADMINxxx` ↔ `adminxxx@edu.my`（管理员）。
- **加密规范：** 密码采用 `argon2id`（`PASSWORD_ARGON2ID`）哈希；`id_number_encrypted` 与 `phone_encrypted` 使用 `aes-256-gcm` 加密（12 字节随机 IV + 16 字节认证标签，密钥来自 `DATA_ENCRYPTION_KEY`）；OTP 与激活码均以哈希（`SHA-256` / `Argon2id`）存库，严禁明文存储。
- **安全控制参数：** 账号输错 5 次锁定 5 分钟；同 IP 累计输错 10 次锁定 5 分钟；OTP 为 6 位数字、5 分钟有效、最多允许输错 5 次；`/mock-inbox` 严格绑定当前会话的 `pending_2fa_user_id` 或 `auth()->id()`；数据库 Session Cookie 启用 `HttpOnly=true`、`SameSite=lax`，`SESSION_SECURE_COOKIE` 与 `SESSION_IDLE_MINUTES`（默认 `15`）支持通过 `.env` 配置。
- **Windows 沙箱 Git 提示：** 若在沙箱内操作 `.git/index.lock` 遇到权限拒绝，可在执行 Git 提交命令时启用 `BypassSandbox: true`。

## 重点审阅项（Review Focus）

1. **`user_code` 与 `email` 的大小写/首尾空格归一化：** 登录或 `/activate` 输入 `' s26001 '`、`'S26001@EDU.MY'` 时必须自动归一化（`trim` + 忽略大小写匹配），避免误判失败并错误累计 `ip_lockouts` —— *在 Task 3 与 Task 4 中用测试锁定*。
2. **5 分钟锁定到期后的自动恢复：** 当 `locked_until <= now()` 时，下一次正确密码登录必须顺利通过并重置 `failed_attempts = 0`，不能一直卡在 5 次失败状态 —— *在 Task 4 中用测试锁定*。
3. **防止通过 `/activate` 劫持已激活或已封禁账号：** 对已激活的 `S26001` 或被封禁账号提交 `/activate` 必须拒绝，记录 `ACTIVATION_FAIL`，且绝不能覆盖原有密码或个人隐私数据 —— *在 Task 3 中用测试锁定*。
4. **IDOR / Admin 接口遇到不存在或非法路由 ID：** 访问 `/student/grades/999999` 或非管理员访问 `/admin/users/999/ban` 时，必须规范返回 `403`/`404`（绝不能抛出 `500` SQL 异常），并在越权路由中记录 `UNAUTHORIZED_ACCESS` —— *在 Task 5 与 Task 7 中用测试锁定*。
5. **严格 CSP 与 Blade/Alpine 交互兼容性：** 通过 Vite 本地打包 Tailwind 与 Alpine.js（而非依赖带 `unsafe-eval` 或未锁定的外部 CDN），确保开启 `Content-Security-Policy` 后 Admin IDS 实时轮询和 PII Reveal 开关仍正常工作 —— *在 Task 8 中用测试锁定*。

---

## 文件结构规划（File Structure Map）

- `app/Services/FieldEncryptionService.php` —— `AES-256-GCM` 加解密服务及 `id_number`、`phone` 脱敏方法。
- `app/Services/SecurityLogger.php` —— 统一写入 `security_logs` 的审计日志服务。
- `app/Services/ActivationService.php` —— `/activate` 校验、强密码哈希、PII 加密与账号激活状态流转。
- `app/Services/LockoutService.php` —— 账号 5 次锁定、IP 10 次锁定及 Admin 手动解锁服务。
- `app/Services/OtpService.php` —— 6 位 `SHA-256` OTP 生成、`MockEmail` 写入与 5 次容错校验。
- `app/Services/UserProvisioningService.php` —— 顺序生成 `user_code` + `@edu.my`、一次性激活码及按 `programme` 自动绑课。
- `app/Services/CourseService.php` —— Admin 新增课程（自动关联匹配专业的所有 `pending` 与 `active` 学生）及修改时间/讲师。
- `app/Rules/StrongPasswordRule.php` —— 强密码规则（至少 10 位、含大小写/数字/特殊字符，且不能包含 `user_code` 或邮箱前缀）。
- `app/Models/{User,IpLockout,OtpCode,MockEmail,Course,Enrollment,Grade,Announcement,SecurityLog}.php` —— Eloquent 模型与关联关系。
- `app/Policies/{GradePolicy,CoursePolicy,ProfilePolicy}.php` —— 资源归属与角色权限策略。
- `app/Http/Middleware/{EnsureTwoFactorVerified,EnsureNotBanned,IdleTimeoutMiddleware,SecurityHeadersMiddleware,EnsureRole}.php` —— 认证、会话超时、封禁拦截、角色检查与安全响应头中间件。
- `app/Http/Controllers/Auth/{ActivationController,LoginController,TwoFactorController,MockInboxController}.php` —— 账号激活、登录、2FA 验证与会话隔离邮箱。
- `app/Http/Controllers/{DashboardController,ProfileController,AnnouncementController}.php` —— 统一仪表盘、个人资料查看/解密/改手机号/改密、公告浏览。
- `app/Http/Controllers/Student/{TimetableController,GradeController}.php` —— 学生课表与只读成绩单。
- `app/Http/Controllers/Lecturer/CourseController.php` —— 讲师授课列表与成绩录入。
- `app/Http/Controllers/Admin/{UserController,CourseController,AnnouncementController,SecurityDashboardController}.php` —— 管理员用户签发、课程管理、公告管理、IDS 监控看板与 CSV 导出。
- `database/migrations/*` & `database/seeders/DatabaseSeeder.php` —— 数据库表结构与英文演示数据（`ADMIN001`、`LEC001–002`、`S26001–005`、5 门课程）。
- `resources/views/**` & `design-system/secure-campus-sso/MASTER.md` —— `ui-ux-pro-max` 视觉规范与英文 Blade 模板。
- `tests/{Unit,Feature}/*` —— 自动化安全与功能测试套件。

---

### Task 1：Laravel 12 项目脚手架、安全配置、数据库迁移与英文演示数据

**涉及文件：**
- Create: 仓库根目录下的 Laravel 项目文件（保留 `docs/`、`BTIS2073 Project.pdf`、`Secure_Campus_SSO_Portal.md`）
- Create: `config/security.php`
- Modify: `.env`, `.env.example`, `config/hashing.php`, `config/session.php`
- Create: `database/migrations/2026_12_01_000001_create_campus_portal_tables.php`
- Create: `app/Models/{User,IpLockout,OtpCode,MockEmail,Course,Enrollment,Grade,Announcement,SecurityLog}.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/DatabaseSeedTest.php`

**接口约定（Interfaces）：**
- Produces:
  - `config('security.idle_timeout_minutes')`（int，默认 `15`）、`config('security.data_encryption_key')`（base64 32 字节密钥）、`config('security.account_max_attempts')`（`5`）、`config('security.ip_max_attempts')`（`10`）、`config('security.lockout_minutes')`（`5`）。
  - Eloquent 模型：`User`、`IpLockout`、`OtpCode`、`MockEmail`、`Course`、`Enrollment`、`Grade`、`Announcement`、`SecurityLog` 及标准关联方法（`User::enrollments()`、`User::coursesTaught()`、`Course::lecturer()`、`Course::enrollments()`、`Grade::student()`、`Grade::course()`）。
  - 预置演示账号：`ADMIN001`、`LEC001`、`LEC002`、`S26001`、`S26002`、`S26003`（`active`，演示密码 `Campus@2026!`）以及 `S26004`（`BIT`，`pending`，激活码 `ACT-26004`）、`S26005`（`BCS`，`pending`，激活码 `ACT-26005`）。

- [ ] **Step 1：在仓库根目录搭建 Laravel 12 且不覆盖已有文档**

先在 `_laravel_tmp` 创建项目，再将文件移入根目录（保留现有 `docs/`、`BTIS2073 Project.pdf`、`Secure_Campus_SSO_Portal.md`、`.git`），确保生成 `database/database.sqlite`，并在 `.env` 与 `.env.example` 中写入 `DATA_ENCRYPTION_KEY`、`HASH_DRIVER=argon2id`、`SESSION_DRIVER=database`、`SESSION_HTTP_ONLY=true`、`SESSION_SAME_SITE=lax`、`SESSION_SECURE_COOKIE=false`、`SESSION_IDLE_MINUTES=15`。

- [ ] **Step 2：编写失败测试 `tests/Feature/DatabaseSeedTest.php`**

```php
public function test_seeder_creates_expected_accounts_courses_hashes_and_encrypted_pii(): void
{
    $this->seed();
    $admin = User::where('user_code', 'ADMIN001')->firstOrFail();
    $s1 = User::where('user_code', 'S26001')->firstOrFail();
    $s4 = User::where('user_code', 'S26004')->firstOrFail();

    $this->assertSame('admin001@edu.my', $admin->email);
    $this->assertStringStartsWith('$argon2id$', $admin->password_hash);
    $this->assertNotEquals('020514-01-1234', $s1->id_number_encrypted);
    $this->assertSame('pending', $s4->status);
    $this->assertNull($s4->password_hash);
    $this->assertCount(3, $s4->enrollments); // BTIS2073, BTIS2043, MPU3183
    $this->assertDatabaseCount('courses', 5);
}
```

- [ ] **Step 3：运行测试确认其失败**

运行：`php artisan test tests/Feature/DatabaseSeedTest.php`
预期：由于迁移、模型和 Seeder 尚未创建而 FAIL。

- [ ] **Step 4：实现 `config/security.php`、迁移文件、Eloquent 模型和 `DatabaseSeeder`**

创建设计文档 5.6 节规定的全部 10 张表（`users`、`ip_lockouts`、`otp_codes`、`mock_emails`、`courses`、`enrollments` 联合唯一 `(student_id, course_id)`、`grades` 联合唯一 `(student_id, course_id)`、`announcements`、`security_logs`、`sessions`）。在 `User` 模型中重写 `getAuthPasswordName()` 返回 `'password_hash'`。按设计文档 5.7 节填充英文预置账号、5 门课程、选课关系、示例成绩、公告和基线日志（已激活用户的敏感字段使用 `aes-256-gcm` 密文格式）。

- [ ] **Step 5：运行测试确认通过**

运行：`php artisan test tests/Feature/DatabaseSeedTest.php`
预期：PASS（全部断言通过）。

- [ ] **Step 6：提交（Commit）**

提交 Laravel 基础骨架、配置、迁移、模型、Seeder 与 `DatabaseSeedTest.php`（`feat: scaffold Laravel 12 portal schema and English demo seed`）。

---

### Task 2：加密服务（`AES-256-GCM`）、强密码规则与安全审计日志器

**涉及文件：**
- Create: `app/Services/FieldEncryptionService.php`
- Create: `app/Rules/StrongPasswordRule.php`
- Create: `app/Services/SecurityLogger.php`
- Test: `tests/Unit/FieldEncryptionServiceTest.php`
- Test: `tests/Unit/StrongPasswordRuleTest.php`

**接口约定（Interfaces）：**
- Consumes: `config('security.data_encryption_key')`, `App\Models\SecurityLog`.
- Produces:
  - `FieldEncryptionService::encrypt(?string $plaintext): ?string`（返回 base64 编码的 JSON `{iv, tag, ciphertext}`）
  - `FieldEncryptionService::decrypt(?string $payload): ?string`（若密文或认证标签被篡改则抛出 `RuntimeException`）
  - `FieldEncryptionService::maskIdNumber(?string $plaintext): string`（例如 `********1234`）
  - `FieldEncryptionService::maskPhone(?string $plaintext): string`（例如 `012-***-6789`）
  - `StrongPasswordRule::__construct(?string $userCode = null, ?string $email = null)`
  - `SecurityLogger::log(string $eventType, string $severity, ?int $userId, string $ipAddress, string $detail): SecurityLog`

- [ ] **Step 1：编写失败单元测试 `FieldEncryptionServiceTest.php` 与 `StrongPasswordRuleTest.php`**

```php
// FieldEncryptionServiceTest
public function test_encrypts_with_unique_iv_and_rejects_tampered_ciphertext(): void
{
    $svc = app(FieldEncryptionService::class);
    $c1 = $svc->encrypt('020514-01-5678');
    $c2 = $svc->encrypt('020514-01-5678');
    $this->assertNotSame($c1, $c2);
    $this->assertSame('020514-01-5678', $svc->decrypt($c1));
    $this->expectException(\RuntimeException::class);
    $svc->decrypt(substr($c1, 0, -4) . 'AAAA');
}

// StrongPasswordRuleTest
public function test_rejects_weak_passwords_and_user_code_or_email_substrings(): void
{
    $rule = new StrongPasswordRule('S26001', 's26001@edu.my');
    $this->assertFalse(Validator::make(['p' => 'Short1!'], ['p' => [$rule]])->passes());
    $this->assertFalse(Validator::make(['p' => 'Campus@S26001!'], ['p' => [$rule]])->passes());
    $this->assertTrue(Validator::make(['p' => 'Campus#2026Safe'], ['p' => [$rule]])->passes());
}
```

- [ ] **Step 2：运行单元测试确认失败**

运行：`php artisan test tests/Unit/FieldEncryptionServiceTest.php tests/Unit/StrongPasswordRuleTest.php`
预期：由于类不存在而 FAIL。

- [ ] **Step 3：实现 `FieldEncryptionService`、`StrongPasswordRule` 与 `SecurityLogger`**

- `FieldEncryptionService`：从 `config('security.data_encryption_key')` 解码 32 字节密钥（支持 `base64:...` 前缀），使用 `random_bytes(12)` 与 `openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16)`，解密失败或 JSON 无效时抛出 `RuntimeException`。
- `StrongPasswordRule`：强制长度 `>= 10`，正则校验大写、小写、数字与特殊字符，并用 `stripos` 禁止包含 `$userCode` 及邮箱 `@` 前缀。
- `SecurityLogger`：写入 `security_logs`（`user_id`、`ip_address`、`event_type`、`severity`、`detail`）。
- 更新 `DatabaseSeeder` 直接调用 `FieldEncryptionService::encrypt()`，确保预置已激活账号与业务代码使用完全一致的密文格式。

- [ ] **Step 4：运行测试确认通过**

运行：`php artisan test tests/Unit/FieldEncryptionServiceTest.php tests/Unit/StrongPasswordRuleTest.php tests/Feature/DatabaseSeedTest.php`
预期：PASS。

- [ ] **Step 5：提交（Commit）**

提交服务、校验规则与单元测试（`feat: add AES-256-GCM field encryption, strong password rule, and security logger`）。

---

### Task 3：校园账号激活（`/activate`）与防抢先激活保护

**涉及文件：**
- Create: `app/Services/ActivationService.php`
- Create: `app/Services/LockoutService.php`（先提供供激活与登录共用的 IP 失败计数接口）
- Create: `app/Http/Controllers/Auth/ActivationController.php`
- Create: `resources/views/auth/activate.blade.php`（先提供基础功能页面，Task 8 统一美化）
- Modify: `routes/web.php`
- Test: `tests/Feature/ActivationTest.php`

**接口约定（Interfaces）：**
- Consumes: `FieldEncryptionService`, `StrongPasswordRule`, `SecurityLogger`, `LockoutService`.
- Produces:
  - `ActivationService::activate(array $data, string $ipAddress): User`（凭证/激活码/状态不符时抛出 `ValidationException`）
  - `LockoutService::isIpLocked(string $ipAddress): bool`, `LockoutService::recordIpFailure(string $ipAddress, string $context): void`
  - 路由：`GET /activate` (`activate.show`), `POST /activate` (`activate.store`)。

- [ ] **Step 1：编写失败功能测试 `tests/Feature/ActivationTest.php`**

覆盖场景：
1. `test_pending_student_can_activate_with_trimmed_uppercase_code_and_paired_email()`：提交 `user_code: ' s26004 '`、`email: 'S26004@EDU.MY'`、`activation_code: 'ACT-26004'`、`id_number`、`phone` 与强密码 → 跳转 `/login`，`status === 'active'`、`activation_code_hash === null`、`password_hash` 以 `$argon2id$` 开头、PII 为 `AES-256-GCM` 密文、日志记录 `ACCOUNT_ACTIVATED`。
2. `test_wrong_activation_code_fails_and_logs_activation_fail()`：输错激活码 → 返回校验错误、记录 `ACTIVATION_FAIL`、`ip_lockouts.failed_attempts === 1`。
3. `test_already_active_or_banned_account_cannot_be_hijacked_via_activate()`：对已激活 `S26001` 或封禁账号提交 `/activate` → 拒绝、原密码与 PII 不变、记录 `ACTIVATION_FAIL`。
4. `test_weak_password_is_rejected_on_activation()`：弱密码被英文提示拦截。

- [ ] **Step 2：运行测试确认失败**

运行：`php artisan test tests/Feature/ActivationTest.php`
预期：FAIL（404 / 缺少路由与服务）。

- [ ] **Step 3：实现 `LockoutService`（IP 部分）、`ActivationService`、`ActivationController`、基础 `activate.blade.php` 与路由**

对输入执行 `user_code = strtoupper(trim($input))` 和 `email = strtolower(trim($input))`。若 IP 已被锁定、用户不存在、`is_banned`、`status !== 'pending'` 或 `!hash_equals($user->activation_code_hash, hash('sha256', trim($code)))` 则拒绝，同时记录 `ACTIVATION_FAIL` 与 `recordIpFailure()`。校验通过后在 `DB::transaction` 中完成：`Argon2id` 哈希密码、加密 `id_number` 与 `phone`、设置 `status = 'active'`、清空 `activation_code_hash` 并记录 `ACCOUNT_ACTIVATED`。

- [ ] **Step 4：运行测试确认通过**

运行：`php artisan test tests/Feature/ActivationTest.php`
预期：PASS。

- [ ] **Step 5：提交（Commit）**

提交账号激活流程与测试（`feat: implement pre-provisioned campus account activation with anti-takeover checks`）。

---

### Task 4：统一登录、5 次账号 / 10 次 IP 锁定、2FA 模拟邮箱与会话安全加固

**涉及文件：**
- Modify: `app/Services/LockoutService.php`
- Create: `app/Services/OtpService.php`
- Create: `app/Http/Controllers/Auth/{LoginController,TwoFactorController,MockInboxController}.php`
- Create: `app/Http/Middleware/{EnsureTwoFactorVerified,EnsureNotBanned,IdleTimeoutMiddleware,SecurityHeadersMiddleware,EnsureRole}.php`
- Modify: `bootstrap/app.php`（注册中间件别名与全局 `SecurityHeadersMiddleware`）
- Create: `resources/views/auth/{login,otp,mock-inbox}.blade.php`（先提供基础页面，Task 8 美化）
- Modify: `routes/web.php`
- Test: `tests/Feature/AuthAndLockoutTest.php`

**接口约定（Interfaces）：**
- Consumes: `SecurityLogger`, `OtpCode`, `MockEmail`, `User`, `IpLockout`.
- Produces:
  - `LockoutService::isAccountLocked(User $user): bool`, `recordAccountFailure(User $user, string $ip): void`, `resetAccountFailures(User $user): void`, `resetIpFailures(string $ip): void`, `unlockUser(User $admin, User $target, string $ip): void`, `unlockIp(User $admin, IpLockout $lock, string $ip): void`
  - `OtpService::issueForUser(User $user): OtpCode`, `verify(User $user, string $plainCode): string`（返回 `'valid' | 'invalid' | 'exhausted' | 'expired'`）
  - 中间件别名：`'2fa.verified'`、`'not.banned'`、`'idle.timeout'`、`'role'`
  - 路由：`/login`、`/logout`、`/otp`、`/otp/resend`、`/mock-inbox`。

- [ ] **Step 1：编写失败功能测试 `tests/Feature/AuthAndLockoutTest.php`**

覆盖所有认证与 Review Focus 场景：
1. `test_user_can_login_with_trimmed_user_code_or_email_and_otp()`：密码通过后跳转 `/otp`（设置 `pending_2fa_user_id`，此时 `/dashboard` 仍被拦截）；输入正确 6 位 OTP 后写入 `2fa_verified = true`、重新生成 Session ID 并记录 `LOGIN_SUCCESS`。
2. `test_pending_and_banned_users_cannot_login()`：`S26004`（`pending`）提示前往 `/activate`；被封禁用户直接拒绝且不签发 OTP。
3. `test_five_failed_passwords_lock_account_for_five_minutes_without_locking_admin_ip()`：连续 5 次输错 `S26001` 密码锁定该账号 5 分钟并记录 `ACCOUNT_LOCKED`；同一 IP（`127.0.0.1`）下的 `ADMIN001` 仍可正常登录。
4. `test_ten_failed_attempts_across_unknown_accounts_lock_ip_for_five_minutes()`：`127.0.0.1` 连续 10 次失败登录触发 `ip_lockouts.locked_until`（+5 分钟）并记录 `IP_LOCKED`。
5. `test_expired_account_lockout_recovers_automatically_on_valid_login()`：时间推进 +6 分钟后，`S26001` 可直接正常登录且 `failed_attempts === 0`。
6. `test_mock_inbox_is_isolated_to_pending_2fa_session_and_five_wrong_otps_invalidates_challenge()`：无 `pending_2fa_user_id` 的未登录访客访问 `/mock-inbox` 返回 `403`；待验证 `S26001` 仅能看到 `s26001@edu.my` 的邮件；OTP 连续输错 5 次清空 `pending_2fa_user_id` 并记录 `LOGIN_FAIL`。
7. `test_idle_timeout_expires_session_and_security_headers_are_present()`：超过 `SESSION_IDLE_MINUTES` 后访问受保护页面会销毁会话并跳转 `/login`；响应包含 `HttpOnly`、`SameSite=lax` Cookie 以及 `X-Frame-Options: DENY`、`X-Content-Type-Options: nosniff`、`Content-Security-Policy`。

- [ ] **Step 2：运行测试确认失败**

运行：`php artisan test tests/Feature/AuthAndLockoutTest.php`
预期：FAIL。

- [ ] **Step 3：实现 `LockoutService`、`OtpService`、认证控制器、中间件、`bootstrap/app.php` 与路由**

确保：
- 当 `users.locked_until` 已过期（`<= now()`）时，在校验密码前先重置 `failed_attempts = 0` 与 `locked_until = null`；`ip_lockouts` 同理。
- `OtpService::issueForUser()` 作废该用户此前未使用的 OTP，存入 `hash('sha256', $code)`（`expires_at = now()->addMinutes(5)`），并向 `mock_emails` 写入英文验证邮件（`subject: 'Campus Portal Verification Code (2FA)'`）。
- `MockInboxController::index()` 读取 `$targetUserId = session('pending_2fa_user_id') ?? Auth::id(); abort_unless($targetUserId, 403);` 并仅查询该用户的最近 5 封邮件。
- `IdleTimeoutMiddleware` 按 `config('security.idle_timeout_minutes') * 60` 检查 `session('last_activity')`，活跃请求刷新 `last_activity = time()`。

- [ ] **Step 4：运行测试确认通过**

运行：`php artisan test tests/Feature/AuthAndLockoutTest.php`
预期：PASS。

- [ ] **Step 5：提交（Commit）**

提交登录、2FA、防爆破锁定与会话加固（`feat: implement login, 5-min account/IP lockouts, session-scoped 2FA OTP, and idle timeout`）。

---

### Task 5：学生门户、隐私字段解密/改手机号、自助改密与 IDOR `403` 防护

**涉及文件：**
- Create: `app/Policies/{GradePolicy,CoursePolicy,ProfilePolicy}.php`
- Modify: `bootstrap/app.php`（全局捕获 `403` 授权异常并写入 `UNAUTHORIZED_ACCESS` 日志）
- Create: `app/Http/Controllers/{DashboardController,ProfileController,AnnouncementController}.php`
- Create: `app/Http/Controllers/Student/{TimetableController,GradeController}.php`
- Create: `resources/views/{dashboard,profile,announcements}.blade.php`, `resources/views/student/{timetable,grades}.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/StudentPortalAndIdorTest.php`

**接口约定（Interfaces）：**
- Consumes: `FieldEncryptionService`, `StrongPasswordRule`, `SecurityLogger`, 认证中间件组（`auth`, `2fa.verified`, `not.banned`, `idle.timeout`, `role:student`）。
- Produces:
  - Policies：`GradePolicy::view(User, Grade)`、`GradePolicy::updateForCourse(User, Course)`、`CoursePolicy::viewTeaching(User, Course)`、`ProfilePolicy::view(User, User)`
  - 路由：`/dashboard`、`/profile`、`/profile/reveal`、`/profile/phone`、`/profile/password`、`/announcements`、`/student/timetable`、`/student/grades`、`/student/grades/{grade}`。

- [ ] **Step 1：编写失败功能测试 `tests/Feature/StudentPortalAndIdorTest.php`**

覆盖场景：
1. `test_student_profile_masks_pii_by_default_and_allows_owner_reveal()`：`/profile` 默认只展示 `********` / `***` 脱敏字符串，不暴露明文 IC/电话；`/profile/reveal` 仅对本人返回解密后的明文。
2. `test_phone_update_requires_current_password_reencrypts_with_new_iv_and_logs_event()`：当前密码错误被拒绝；校验通过后使用新随机 IV 重新加密 `phone_encrypted`（密文与旧值不同）并记录 `PROFILE_UPDATED`。
3. `test_password_change_enforces_policy_rejects_reuse_invalidates_other_sessions_and_logs()`：为 `S26001` 模拟第二条在线 `sessions` 记录 → 改密后其他会话被删除、当前会话保持有效、密码以 `Argon2id` 存库并记录 `PASSWORD_CHANGED`。
4. `test_student_idor_on_peer_grade_or_missing_grade_returns_403_and_logs_unauthorized_access()`：`S26001` 访问 `S26002` 的成绩 `/student/grades/{s2GradeId}` 返回 `403` 并记录 `UNAUTHORIZED_ACCESS`；访问 `/student/grades/999999` 规范返回 `404`（不报 `500`）。
5. `test_student_timetable_shows_enrolled_courses_and_announcements_are_readable()`：`S26001` 仅看到 `BTIS2073`、`BTIS2043`、`MPU3183`，看不到 `BCS2013`。

- [ ] **Step 2：运行测试确认失败**

运行：`php artisan test tests/Feature/StudentPortalAndIdorTest.php`
预期：FAIL。

- [ ] **Step 3：实现 Policies、全局 `403` 日志监听、控制器、基础视图与路由**

在 `bootstrap/app.php` 的 `withExceptions()` 中捕获 `AccessDeniedHttpException`（封装了 Laravel `AuthorizationException`）：调用 `SecurityLogger::log('UNAUTHORIZED_ACCESS', 'critical', Auth::id(), request()->ip(), ...)` 并渲染英文 `403` 页面。

- [ ] **Step 4：运行测试确认通过**

运行：`php artisan test tests/Feature/StudentPortalAndIdorTest.php`
预期：PASS。

- [ ] **Step 5：提交（Commit）**

提交学生门户、资料/密码安全与 IDOR 审计（`feat: implement student portal, PII reveal/phone update, password change, and IDOR 403 logging`）。

---

### Task 6：讲师授课表与课程归属限定成绩管理

**涉及文件：**
- Create: `app/Http/Controllers/Lecturer/CourseController.php`
- Create: `resources/views/lecturer/{courses,course-grades}.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/LecturerGradingTest.php`

**接口约定（Interfaces）：**
- Consumes: `CoursePolicy::viewTeaching`, `GradePolicy::updateForCourse`, `SecurityLogger`.
- Produces:
  - 路由（受 `role:lecturer` 保护）：`GET /lecturer/courses`、`GET /lecturer/courses/{course}/grades`、`POST /lecturer/courses/{course}/grades/{student}`。
  - 等第换算辅助方法（`80–100: A`、`75–79: A-`、`70–74: B+`、`65–69: B`、`60–64: B-`、`50–59: C`、`0–49: F`）。

- [ ] **Step 1：编写失败功能测试 `tests/Feature/LecturerGradingTest.php`**

覆盖场景：
1. `test_lecturer_can_view_own_courses_and_update_enrolled_student_grade()`：`LEC001` 将 `S26001` 的 `BTIS2073` 成绩更新为 `91` → `grades.score === 91`、`grade_letter === 'A'`、`updated_by === $lec1->id`，记录 `GRADE_UPDATED`。
2. `test_lecturer_cannot_view_or_grade_another_lecturers_course()`：`LEC002` 访问 `GET /lecturer/courses/{btis2073}` 或 `POST .../grades/{s26001}` 返回 `403` 并记录 `UNAUTHORIZED_ACCESS`。
3. `test_lecturer_cannot_grade_student_not_enrolled_in_course()`：`LEC001` 给未选修 `BTIS2073`（`BIT`）的 `S26003`（`BCS`）录成绩被拒绝（`422`/`403`）。
4. `test_student_accessing_lecturer_routes_gets_403_and_logs_unauthorized_access()`。

- [ ] **Step 2：运行测试确认失败**

运行：`php artisan test tests/Feature/LecturerGradingTest.php`
预期：FAIL。

- [ ] **Step 3：实现 `Lecturer\CourseController`、基础视图与路由**

校验选课记录存在性（`Enrollment::where('course_id', $course->id)->where('student_id', $student->id)->exists()`），校验分数为 `0..100` 整数，执行 `Grade::updateOrCreate(...)` 并记录 `GRADE_UPDATED`。

- [ ] **Step 4：运行测试确认通过**

运行：`php artisan test tests/Feature/LecturerGradingTest.php`
预期：PASS。

- [ ] **Step 5：提交（Commit）**

提交讲师打分与归属校验（`feat: implement lecturer course-scoped grading and RBAC/IDOR enforcement`）。

---

### Task 7：Admin 后台——账号签发、轻量课程管理、公告管理与实时 IDS 监控面板

**涉及文件：**
- Create: `app/Services/{UserProvisioningService,CourseService}.php`
- Create: `app/Http/Controllers/Admin/{UserController,CourseController,AnnouncementController,SecurityDashboardController}.php`
- Create: `resources/views/admin/{users,courses,announcements,security-dashboard}.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminPortalTest.php`

**接口约定（Interfaces）：**
- Consumes: `SecurityLogger`, `LockoutService`, `Course`, `Enrollment`, `User`, `Announcement`.
- Produces:
  - `UserProvisioningService::provision(array $data, User $admin, string $ip): array`（返回 `['user' => User, 'activation_code' => string]`）
  - `CourseService::create(array $data, User $admin, string $ip): array`（返回 `['course' => Course, 'enrolled_count' => int]`）
  - `CourseService::updateScheduleAndLecturer(Course $course, array $data, User $admin, string $ip): Course`
  - 路由（受 `role:admin` 保护）：`/admin/users`（`index`、`store`、`ban`、`unban`、`unlock`）、`/admin/courses`（`index`、`store`、`update`）、`/admin/announcements`（`index`、`store`、`update`、`destroy`）、`/admin/security`（`index`、`logsJson`、`unlockIp`、`exportCsv`）。

- [ ] **Step 1：编写失败功能测试 `tests/Feature/AdminPortalTest.php`**

覆盖场景：
1. `test_non_admin_cannot_access_any_admin_route_and_logs_unauthorized_access()`：`S26001` 与 `LEC001` 访问 `/admin/users`、`/admin/courses`、`/admin/security` 返回 `403` 并记录 `UNAUTHORIZED_ACCESS`。
2. `test_admin_provisioning_student_generates_sequential_code_email_and_auto_enrolls_by_programme()`：签发 `BIT` 学生 → 自动生成 `S26006` + `s26006@edu.my`、`status === 'pending'`、返回一次性激活码、自动选修 `BTIS2073`/`BTIS2043`/`MPU3183`，记录 `USER_PROVISIONED`。
3. `test_admin_ban_immediately_deletes_user_db_sessions_and_unlock_clears_lockout()`：封禁在线的 `S26001` 后删除其全部 `sessions` 行，使其下次请求立刻跳转 `/login`；解锁被锁账号重置 `failed_attempts = 0` 与 `locked_until = null` 并记录 `USER_UNLOCKED`。
4. `test_admin_course_creation_auto_enrolls_active_and_pending_students_and_validates_lecturer()`：创建 `BTIS2093`（`BIT`、`LEC002`）自动关联 `S26001`、`S26002`（`active`）和 `S26004`（`pending`）并记录 `COURSE_CREATED`；重复 `course_code` 被拒；提交学生 ID 作为 `lecturer_id` 返回 `422`。
5. `test_admin_updating_course_schedule_and_lecturer_shifts_grading_access_immediately()`：将 `BTIS2073` 改派给 `LEC002` 后记录 `COURSE_UPDATED`，`LEC001` 立刻返回 `403` 而 `LEC002` 获得打分权限。
6. `test_admin_announcements_crud_and_ids_dashboard_json_and_csv_export()`：公告增删改、日志筛选 JSON 接口与 CSV 导出均正常返回 `200`。

- [ ] **Step 2：运行测试确认失败**

运行：`php artisan test tests/Feature/AdminPortalTest.php`
预期：FAIL。

- [ ] **Step 3：实现 `UserProvisioningService`、`CourseService`、4 个 Admin 控制器、基础视图与路由**

确保 `UserProvisioningService` 顺序计算下一个编号（`S26006`、`LEC003`、`ADMIN002`）、生成 `ACT-XXXXXX` 随机激活码并存 `SHA-256` 哈希，且自动关联匹配 `BIT`/`BCS` + `ALL` 的课程。确保 `CourseService::create()` 对 `course_code` 转大写并校验唯一性、校验 `lecturer_id` 对应用户角色为 `lecturer`。确保 `CourseService::updateScheduleAndLecturer()` 仅更新 `schedule_info` 与 `lecturer_id`（保持 `course_code` 与 `programme` 不可变）。

- [ ] **Step 4：运行测试确认通过**

运行：`php artisan test tests/Feature/AdminPortalTest.php`
预期：PASS。

- [ ] **Step 5：提交（Commit）**

提交 Admin 服务、控制器与测试（`feat: implement admin provisioning, lightweight course management, announcements, and IDS dashboard`）。

---

### Task 8：`ui-ux-pro-max` 设计系统、精致英文界面、CSP 验证与演示说明文档

**涉及文件：**
- Create: `design-system/secure-campus-sso/MASTER.md`（直接基于 `ui-ux-pro-max` 数据表与 `references/pro-rules.md` 提炼）
- Modify: `package.json`, `vite.config.js`, `resources/css/app.css`, `resources/js/app.js`（通过 Vite 本地打包 Tailwind + Alpine.js，避免外部脚本 CDN 以保持严格 CSP）
- Modify: `resources/views/layouts/{app,guest}.blade.php` 及所有 auth/student/lecturer/admin Blade 视图 + `resources/views/errors/403.blade.php`
- Modify: `app/Http/Middleware/SecurityHeadersMiddleware.php`（匹配 Vite 产物的严格 CSP）
- Create: `README.md`
- Test: `tests/Feature/SecurityHardeningTest.php`

**接口约定（Interfaces）：**
- Consumes: Task 3–7 定义的所有路由、控制器与 Blade 变量；`ui-ux-pro-max` 技能资源（`C:\Users\SWK\.gemini\config\plugins\ui-ux-pro-max\skills\ui-ux-pro-max\data\*` 与 `references/pro-rules.md`）。
- Produces: 完整英文门户界面、Vite 生产构建产物（`public/build/*`）、含演示脚本的 `README.md`，以及全量通过的 `php artisan test`。

- [ ] **Step 1：查阅 `ui-ux-pro-max` 数据/规范并生成 `design-system/secure-campus-sso/MASTER.md`**

由于本地未安装 Python，直接读取 `ui-ux-pro-max` 下的 `data/styles.csv`、`data/colors.csv`、`data/typography.csv` 及 `references/pro-rules.md`，针对学术安全门户与监控看板提取视觉体系（`Trust & Authority`、深海军蓝/板岩色 + 翠绿/琥珀/绯红安全语义色、`>= 4.5:1` 对比度、清晰聚焦环、统一使用内联 SVG 图标而非 Emoji、表单显式标签、`44x44px` 点击热区），整理保存至 `design-system/secure-campus-sso/MASTER.md`。

- [ ] **Step 2：编写失败测试 `tests/Feature/SecurityHardeningTest.php`**

覆盖场景：
1. `test_csrf_token_is_required_on_state_changing_post_routes()`：不带 CSRF Token 提交 `POST /login` 或 `/admin/users` 返回 `419`。
2. `test_xss_payload_in_announcement_or_name_is_escaped_in_blade_html()`：公告标题/内容包含 `<script>alert(1)</script>` 时，`/announcements` 页面输出转义后的 `&lt;script&gt;alert(1)&lt;/script&gt;`，绝不输出原始 `<script>`。
3. `test_csp_and_security_headers_block_framing_and_inline_script_abuse()`：验证 `Content-Security-Policy`、`X-Frame-Options: DENY`、`X-Content-Type-Options: nosniff`、`Referrer-Policy` 存在且合法。

- [ ] **Step 3：通过 Vite 打包 Tailwind + Alpine.js 并按 `MASTER.md` 美化全部英文视图**

安装并构建前端资源（若 `npm install` 需联网则按沙箱规则处理；若离线则回退到本地静态资产），完善页面体验：
- 访客认证页（`/login`、`/activate`、`/otp` 及内嵌会话隔离 Mock Campus Inbox 抽屉/弹窗）。
- 登录后主布局（按角色显示的侧边/顶部导航、会话闲置倒计时提示、退出按钮、英文状态提示条）。
- 学生页面（含脱敏 IC/电话 + Reveal 按钮 + 改手机号 + 改密码的 Profile 页、课表页、成绩页、公告页）。
- 讲师页面（我的课程、学生成绩录入表）。
- 管理员页面（用户列表与签发面板 + 一次性激活码横幅提示、课程列表与新增/修改时间与讲师、公告 CRUD、安全监控面板含风险等级标签、活跃账号/IP 锁定倒计时与解锁按钮、可筛选实时轮询审计日志及 CSV 导出）。

- [ ] **Step 4：编写 `README.md`（安装指南、预置账号与 BTIS2073 现场演示剧本）**

写明 Windows/macOS 完整启动步骤（`composer install`、`cp .env.example .env`、`php artisan key:generate`、`DATA_ENCRYPTION_KEY`、`php artisan migrate --seed`、`php artisan serve`）、所有预置账号（`ADMIN001`、`LEC001`、`LEC002`、`S26001–S26003`、待激活 `S26004`/`S26005` 及激活码），以及对应 [Secure_Campus_SSO_Portal.md](../../Secure_Campus_SSO_Portal.md) 第 5 节的 5 步现场演示脚本。

- [ ] **Step 5：运行全量测试与构建检查**

运行：`php artisan test`
预期：全部 Unit 与 Feature 测试 PASS（`0` 失败、`0` 跳过）。
运行：`php artisan route:list`，并确认 `public/build/manifest.json` 已生成。

- [ ] **Step 6：提交（Commit）**

提交视觉规范、精美界面、Vite 构建产物、加固测试与 `README.md`（`feat: apply ui-ux-pro-max English portal UI, security headers, and demo docs`）。

---

## 自检结果（Self-Review Results）

- **设计文档覆盖度：**
  - 方案 A 统一门户 + 数据库 Session（`HttpOnly`、`SameSite=Lax`、可配 `Secure` 与 `SESSION_IDLE_MINUTES`）→ Task 1、Task 4。
  - 预配对 `@edu.my` 身份 + `/activate` 一次性激活码激活 → Task 1、Task 3。
  - `Argon2id` + `AES-256-GCM` PII 加密 + 默认脱敏 + 本人 Reveal + 改手机号 + 改密码 → Task 1、Task 2、Task 5。
  - 模拟校园邮箱 OTP（6 位、5 分钟有效、5 次输错作废、会话隔离 `/mock-inbox`）→ Task 4。
  - 账号 5 次/5 分钟锁定 + IP 10 次/5 分钟锁定 + Admin 解锁/封禁立即踢下线 → Task 4、Task 7。
  - RBAC 与 IDOR `403` + `UNAUTHORIZED_ACCESS` 日志 → Task 5、Task 6、Task 7。
  - Admin 账号签发、轻量课程管理（查看 + 新增 + 修改上课时间/讲师）、公告 CRUD、实时 IDS 看板 + CSV 导出 → Task 7。
  - `ui-ux-pro-max` 全英文 UI、CSRF/XSS/CSP 测试验证、`README.md` → Task 8。
- **类型与签名一致性：** 已核对 `FieldEncryptionService`、`StrongPasswordRule`、`SecurityLogger`、`LockoutService`、`OtpService`、`ActivationService`、`UserProvisioningService`、`CourseService` 与中间件别名在各任务 `Interfaces` 中完全一致。
- **重点审阅项覆盖：** 5 类潜在边界问题均已分别在 Task 3、Task 4、Task 5、Task 7 与 Task 8 中绑定具体测试用例。
