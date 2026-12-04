# CCOD Super Administrator Guide

**Audience:** Super Administrators of the CCOD client portal  
**Purpose:** Explain the portal features, available actions, access rules, notifications, and operational behaviour from an administrator's perspective.  
**Repository review baseline:** `ArtecCo/ccod_v1`, reviewed source snapshot `bf535628be72b7f335404d15f3df81877135550f`.  
**Important:** Menu visibility and available actions can vary with permissions and the current application configuration. This guide describes the behaviour found in the reviewed source; confirm live deployment settings before treating operational schedules as production guarantees.

---

## 1. What a Super Administrator can do

A Super Administrator is a client-portal role intended to manage the customer-facing CCOD environment across projects and subscriptions. An active membership in the `super_admin` role provides the managed client-portal permissions globally.

Super Administrator access is not the same as Developer Panel access. It does not automatically grant access to developer-only controls such as global styling, global tab visibility, global MFA administration, database browsing, application logs, maintenance controls, queue/failed-job administration, developer invitations, or the developer audit-log resource.

### 1.1 Before you begin

- Sign in with an activated account and complete authenticator enrolment when prompted.
- Use the client portal for customer-facing administration.
- Confirm that you are operating in the intended Business Unit, Project, and Subscription context before changing assignments.
- Treat deletion and access changes as consequential. Some actions are permanent or immediately change other users' effective access.
- Use the notification inbox and available activity details to verify important changes.

### 1.2 Main areas in the client portal

Depending on permissions and configuration, the client portal navigation includes:

| Area | Purpose |
|---|---|
| Dashboard | High-level view of the portal and monitored estate |
| Notifications | In-app notification inbox |
| Subscription navigation | Subscription pages grouped under Business Units and Projects |
| User Invitations | Invite users to register |
| Users | Manage activated portal users and group membership |
| User Groups | Bundle users, a role, and project scope |
| Business Units | Organise projects into business units |
| Projects | Organise subscriptions and user-group access |
| Subscriptions | Review subscription inventory and monitoring data |
| Roles & Permissions | Define managed portal roles and permissions |
| Access Requests | Review requests to join user groups |
| Notification Rules | Configure event-driven notification rules |
| Webhook Destinations | Configure external notification endpoints |
| Documentation | View portal documentation where permitted |
| Account/Profile | Review personal account and access information |

A missing menu item usually indicates that the account does not have the relevant permission or that the item is not enabled in the current portal experience. It does not necessarily mean that the underlying data does not exist.

---


**Dashboard: reading the estate overview.**

The Dashboard is the starting point for understanding the monitored estate. Treat dashboard cards and charts as summaries, not as a replacement for opening the underlying subscription module.

Review the available indicators in this order:

1. **Subscription inventory:** compare the visible subscription count with the expected estate. Investigate newly missing or unexpected subscriptions.
2. **Cost position:** review month-to-date spend and cost history. Investigate sudden changes in the subscription Cost tab and resource breakdown.
3. **Alert health:** review severity distribution and identify subscriptions contributing active alerts. Open the Alerts tab for the underlying records.
4. **Security posture:** review score summaries and unhealthy assessments. A score is a posture indicator; open Security to inspect findings.
5. **Web URL health:** review availability and SSL summaries. Open Web URLs for the affected endpoint and latest probe.
6. **Budget risk:** review budget indicators and inspect the subscription's budget amount, actual cost, and forecast.

Consolidated widgets combine information across subscriptions visible to the current account. If two users see different totals, compare their project/group access before assuming the Azure data differs. Always read the widget title, date range, units, currency, and timestamp. A dashboard change does not acknowledge or remediate an Azure alert.

**Dashboard triage**

- Identify the changed metric or status.
- Find the affected subscription/project.
- Open that subscription and select the relevant tab.
- Check the latest module synchronisation status.
- Record the subscription, resource/URL, observed value, timestamp, and severity before escalation.
## 2. Understand the access model

CCOD organises access around this hierarchy:

**Business Unit → Project → Subscription**

Users receive project-scoped access through **User Groups**. A User Group associates:
- one role;
- one or more users;
- one or more projects.

The role determines what actions a member may perform. The projects determine where those permissions apply.

### 2.1 Effective access

A user's effective access depends on the combined state of:
- the user account being active;
- the User Group membership being active;
- the assigned role being active;
- the membership's effective dates, where applicable;
- the projects attached to the group.

An inactive user, inactive role, or inactive membership does not provide normal active access. A Super Administrator role membership is treated as a global client-portal override.

### 2.2 Role priority

The application recognises this role priority order:

1. Viewer
2. Customer
3. Operator
4. Admin
5. Super Admin

The practical permissions granted by a role are determined by its selected permission set. Do not assume that a role's display name alone describes every permission it contains.

### 2.3 Time-bound access

The normal User Group editor does not expose start and expiry fields for individual memberships. Time-bound access is available through the Access Request approval flow, where an approver can grant a membership until a specified future expiry.

### 2.4 Recommended access practice

- Prefer the least-privileged role that allows the user to perform their duties.
- Scope groups to only the projects the members need.
- Use a time-bound approval when access is temporary.
- Review group membership after project or personnel changes.
- Keep at least two active Super Administrators. The application prevents deletion of the last active Super Administrator.

---

## 3. Business Units

Business Units provide a top-level way to organise projects.

### 3.1 Create or edit a Business Unit

The Business Unit form includes:
- **Name:** required; maximum 255 characters.
- **Description:** optional.
- **Projects:** select the projects that belong to the Business Unit.

Use a name that reflects a customer, department, operating division, or other meaningful grouping.

### 3.2 Delete a Business Unit

Deleting a Business Unit does **not** delete its projects. The projects remain, but their Business Unit association is cleared. Review and reassign those projects if the hierarchy should remain organised.

---

## 4. Projects

Projects group subscriptions and define the scope to which User Groups can be attached.

### 4.1 Create or edit a Project

The Project form includes:
- **Project name:** required; maximum 255 characters.
- **Business Unit:** required.
- **Description:** optional.
- **Subscriptions:** a repeatable selection that can associate subscriptions with the project.
- **Tags:** labels for subscriptions in the project; common suggestions include `prod`, `qa`, and `dev`, but custom labels can be used.
- **User Groups:** groups can be associated with the project to grant their members the group's role within the project.

A subscription can be assigned to only one project at a time. The selector excludes subscriptions already assigned to another project.

### 4.2 Understand tags

Tags help distinguish environments or categories. They are labels, not a security boundary. Do not use a tag as a substitute for correct project and User Group access configuration.

### 4.3 Delete a Project

Deleting a project removes its subscription assignments and its User Group-to-project assignments. It does not delete the User Groups themselves or the underlying subscriptions. Recheck access after deleting a project because members may lose access that they previously received through that project.

---

## 5. Subscriptions

Subscriptions represent the Azure subscriptions discovered and monitored by CCOD.

### 5.1 How subscriptions enter CCOD

There is no normal manual **Create Subscription** action in the client portal. Subscription inventory is populated through Azure discovery/synchronisation.

### 5.2 Subscription list

The list can show:
- subscription name;
- subscription ID;
- assigned project;
- health;
- security score;
- month-to-date spend;
- last synchronisation time.

Health, security score, and spend columns may be hidden initially. Use the table's column selector to show or hide available columns. The list supports XLSX export where available.

### 5.3 Edit subscription details

The subscription form includes:
- **Name:** required; maximum 255 characters.
- **Subscription ID:** required; maximum 100 characters; unique.
- **Key Vault reference:** optional; maximum 255 characters. This is a reference/name, not the secret value itself.

### 5.4 Subscription tabs

| Tab | What it is for |
|---|---|
| Overview | Summary information for the selected subscription |
| Cost | Cost trends, budgets, forecasts, and resource cost breakdown |
| Alerts | Azure alert information |
| Security | Security score and Defender assessment information |
| Web URLs | Website endpoints and certificate/availability checks |
| Resources | Discovered Azure resources |
| Metrics | Configured resource metric charts |

The tabs and actions shown depend on the user's permissions and available data.


**Subscription Overview tab.**

The Overview tab combines subscription identity and summary statistics. Identity information can include the subscription name, copyable subscription ID, Business Unit associations (direct or through projects), tags derived from project assignments, and User Groups attached through those projects.

If a subscription appears unassigned, check the Project subscription assignment rather than creating another subscription record. The summary statistics widget is a navigation aid; open the relevant detail tab to investigate a count or health indicator.

The subscription edit form contains only:
- **Subscription Name:** required, maximum 255 characters.
- **Subscription ID:** required, maximum 100 characters, unique.
- **Key Vault Reference:** optional, maximum 255 characters; a reference to the secret location/name, not the secret value.

Editing the display name does not rename the Azure subscription or grant Azure permissions. Subscription inventory is discovered by the Azure synchronisation identity.
### 5.5 Cost tab

The Cost area presents month-to-date and historical cost information, budget information, forecasts, and resource cost breakdowns where data is available.

- Cost viewing and detailed breakdown can be separately permission-controlled.
- Export requires the `cost.export` permission.
- Cost data depends on successful collection and the Azure access available to the synchronisation identity.


**Cost management: detailed interpretation.**

The Cost tab contains multiple views that answer different questions.

**21.1 Summary, history, and table**

The cost summary is the quick current-period view. Confirm its period and currency before comparing it with another subscription. The history chart shows the trend; the history table exposes dated values for closer inspection. A missing point does not necessarily mean zero spend: the source data may not have been collected or may be unavailable.

**21.2 Budgets**

Budget details show configured budget information and the current cost position against it. Review the budget name and amount, period/reset context where shown, actual cost, percentage consumed, and threshold indicator.

A budget threshold notification is an operational signal. It does not prove Azure automatically stopped or throttled spending. Any spending restriction must be implemented separately in Azure.

**21.3 Forecasts**

Forecast values are estimates, not final invoice values. They can change as more usage data arrives or the billing period progresses. When reporting a forecast, state the subscription, period, currency, and whether the amount is actual-to-date or projected.

**21.4 Resource cost breakdown**

The resource cost breakdown is permission-gated separately from general Cost visibility. If the rest of Cost is visible but the breakdown is not, check cost.breakdown.view before assuming the synchronisation failed.

**21.5 Cost troubleshooting**

| Symptom | Check |
|---|---|
| Cost tab unavailable | cost.view and subscription scope |
| Summary empty | Last successful cost sync, period, and Azure Cost Management access |
| History has gaps | Data availability and sync history for those dates |
| Resource breakdown missing | cost.breakdown.view, resource inventory, and resource-cost sync |
| Budget absent | Whether a budget exists in Azure and budget sync status |
| Forecast differs from actual | Compare forecast timestamp/period with actual-to-date |
### 5.6 Alerts tab

The Alerts area presents Azure Monitor alert information, including severity, resource, signal, service, alert group, suppression, condition, and fired/modified details where supplied.

Azure Monitor severity values are:
- Sev0
- Sev1
- Sev2
- Sev3
- Sev4

Use the available filters to narrow the list and open an alert to review its details. Alert viewing, export, and synchronisation permissions are separate.


**Alerts: operational review.**

The Alerts tab contains a severity overview and alert records for the subscription.

Azure Monitor severity values are Sev0 (Critical), Sev1 (Error), Sev2 (Warning), Sev3 (Informational), and Sev4 (Verbose). Severity is not the same as current alert state: a record may be resolved while retaining its original severity.

When reviewing an alert, inspect the alert name/description, severity, state, affected resource and resource ID, signal/monitor condition, monitored service or rule, alert group/suppression information, and fired/modified/resolved timestamps where supplied. Not every Azure payload contains every field.

Use the available filters to narrow the list. Viewing, export, and synchronisation are separate permissions: alerts.view, alerts.export, and alerts.sync.

**Alert triage**

1. Confirm subscription and affected resource.
2. Check severity and whether the alert is active or resolved.
3. Check fired/modified time.
4. Review alert details and signal.
5. Correlate with resource health/metrics if available.
6. Escalate with the alert identifier and timestamps.

CCOD displays and aggregates alert information. It does not remediate the Azure condition merely by displaying it.
### 5.7 Security tab

The Security area provides subscription security score/history and unhealthy Defender assessment information. Available assessment details include severity, resource, assessment type, remediation effort, user impact, and status/cause information.

A security score trend and an individual assessment are different kinds of information: a score summarises posture, while assessments identify specific findings.


**Security: score, history, and assessments.**

The Security tab combines posture-level score information with individual Defender assessment records.

The overview presents the current score and posture indicators. Read the score with its scale and collection timestamp. The history chart shows change over time; the history table provides dated values for comparison with sync events and known changes.

Assessment records describe individual findings. Depending on the Azure payload, fields can include assessment name/description, severity, affected resource, assessment category/type, remediation effort, user impact, status/cause, remediation guidance, and CVE identifiers for vulnerability-related findings.

A security score and an unhealthy assessment are different kinds of information. A score aggregates posture; assessments identify specific findings.

**Security review**

1. Review the current score and last update.
2. Compare the history chart/table with the previous period.
3. Open the assessment list and filter by severity or status.
4. Identify the affected resource and recommendation.
5. Read remediation guidance and confirm the responsible Azure owner.
6. Track remediation through the normal change process.
7. Recheck after a successful security sync.

If the score is blank or stale, check security sync status and the Azure identity's access to security data. If the score is current but assessments are missing, check assessment synchronisation separately.

**Security score presentation classes and classification rules.** The score is stored and displayed as a percentage on a 0–100 scale. In the consolidated Security Overview table, the presentation is:

| Score state | Badge class | Meaning |
|---|---|---|
| No score captured | Gray | No score available |
| Below 80% | Danger | Below the portal's 80% presentation threshold |
| 80% or above | Success | At or above the portal's 80% presentation threshold |

This badge threshold is a presentation rule; it is not an Azure severity category. The subscription-level score widget may use a neutral gray stat with a trend indicator, while the consolidated table applies the badge classes above.

For a **decreasing** score, the synchronisation service can add a configured severity to the `azure.security_score.decreased` event. These classifications are stored in `azure_security_score_classifications` with `minimum_score`, `maximum_score`, `severity`, and `enabled`. The selected enabled row must contain the current score within its inclusive range. If ranges overlap at a boundary, the row with the higher minimum score takes precedence. Improvements do not use this decrease-classification lookup.

The repository defines the classification mechanism and schema but does not seed a fixed set of score bands or severity names. Therefore, the actual configured bands and labels are deployment/database data, not a universal built-in list. To document the live classes precisely, inspect the enabled rows in `azure_security_score_classifications`; do not assume that Azure labels such as High/Medium/Low are automatically populated by this table.
### 5.8 Web URLs tab

The Web URLs area tracks configured website endpoints associated with a subscription.

A URL entry includes:
- URL (required; maximum 2,048 characters);
- Active toggle.

The application normalises trailing slashes and prevents duplicate URLs within the same subscription. The list can show HTTP status, response time, SSL/certificate information, and related status data when available.

Use the Active toggle to enable or disable monitoring for an entry. Filters and URL export are available where permitted; export requires `urls.export`.

**Refresh is not the probe schedule.** A page refresh or short UI refresh interval only updates what the browser displays. It does not define how often the monitoring job checks the endpoint.


**Web URLs and SSL monitoring.**

**24.1 Add a URL**

1. Open the relevant Subscription and select Web URLs.
2. Use the add/create action in the URL relation manager.
3. Enter the full endpoint URL.
4. Enable Active if it should be monitored immediately.
5. Save and confirm it appears in the list.

The URL is required and limited to 2,048 characters. Trailing slashes are normalised and duplicates within the same subscription are prevented.

**24.2 Edit, deactivate, reactivate, delete**

Use Edit to change the endpoint. Deactivate to stop monitoring while retaining the record. Reactivate to resume checks. Delete only when the record should no longer exist. Deactivation is generally preferable for a temporarily retired or maintenance-mode site because the record can later be restored.

**24.3 Health and response information**

The list/statistics can show availability, HTTP status, response time, and certificate information. These values describe the latest collected check, not a continuous real-time connection. Note the check timestamp when reporting an outage.

A failed request can reflect endpoint downtime, DNS/routing/TLS problems, access restrictions, or transient network failure. Correlate repeated checks before declaring a sustained outage.

**24.4 SSL lifecycle**

Certificate information can indicate expiry, days remaining, expiry state, or renewal. When an expiry warning appears, confirm the domain and expiry date, confirm the certificate actually served by the endpoint, notify the certificate owner, track renewal, and confirm the renewed expiry on a later probe. A notification does not renew the certificate.

**24.5 URL troubleshooting**

| Symptom | Check |
|---|---|
| URL not listed | Correct subscription, urls.view, and whether the record was saved |
| No latest status | Active flag and successful URL-check job |
| HTTP error | Endpoint response, routing, DNS, firewall, authentication, timestamp |
| SSL warning after renewal | Latest probe time and certificate served publicly |
| Duplicate URL rejected | Existing entry and trailing-slash normalisation |
| Export unavailable | urls.export |

**HTTP response interpretation (health allowlist).** CCOD considers a URL healthy when the final HTTP response is any 2xx status, or one of the explicitly accepted authentication/network-access statuses **401, 403, 407, or 511**. These responses indicate that the endpoint or access gateway responded even though it requires authentication or denies the caller; they are therefore not automatically classified as an outage.

| HTTP response | CCOD availability result | Interpretation |
|---|---|---|
| 200–299 | Healthy | Successful response |
| 401 | Healthy | Authentication required or credentials missing |
| 403 | Healthy | Access forbidden; server is responding |
| 407 | Healthy | Proxy authentication required |
| 511 | Healthy | Network authentication required |
| 300–399 | Evaluated after redirect | Redirects are followed, up to five; the final response is classified |
| Other 4xx, including 400, 404, 405, 408, 410 and 429 | Unhealthy | Not in the healthy-response allowlist |
| 5xx | Unhealthy | Server-side failure |
| No HTTP response (status 0) | No HTTP result | A transport, TLS or timeout failure is not an HTTP response |

The allowlist is exact: **401, 403, 407 and 511**. A 404 or 429 is not treated as healthy. In the availability-only batch path, 429 and 5xx responses are retried (up to three HTTP-client attempts); if no response is obtained after retries, the last known availability state is retained because the result is inconclusive. The full URL/SSL check path records transport errors separately and can mark the endpoint down.

**SSL status classes.** The SSL column is a three-state result, not a multi-level severity score:

| Stored value | Display | Meaning |
|---|---|---|
| `true` | Valid | A certificate was parsed, is within its validity dates, and matches the URL hostname |
| `false` | Invalid | The certificate is outside its validity period, the hostname check fails, or the HTTPS check cannot establish a TLS connection |
| `null` | N/A / not established | No SSL result is available, for example for HTTP URLs or when certificate metadata cannot be parsed |

Certificate verification is enabled and hostname verification is required. The monitor records certificate subject, issuer, provider, valid-from date, expiry date, and days remaining when those values can be extracted. A negative days-remaining value indicates an expired certificate. A null SSL value must not be reported as a confirmed valid certificate.

**SSL expiry reminder severity classes.** The configured reminder records support these presentation classes:

| Configured severity | Card label | Presentation |
|---|---|---|
| `attention` | ATTENTION | Warning-style emphasis |
| `warning` | WARNING | Attention-style emphasis |
| `critical` | CRITICAL | Attention-style emphasis |
| Any other or missing value | REMINDER | Default warning-style reminder |

Reminder thresholds are stored as enabled `ssl_reminder_rules` records; the source does not hard-code a universal day range for each severity. For a certificate with N days remaining, the service selects the enabled rule with the smallest `threshold_days` that is greater than or equal to N. Only that nearest matching threshold is selected. Expired certificates (negative days remaining) are not sent through this upcoming-expiry reminder path. The `web_url.ssl.expiring` Notification Rule conditions decide whether delivery occurs; the reminder class supplies event severity, not a separate delivery schedule. One delivery is ledgered per URL/certificate-expiry date to prevent repeated reminders for the same certificate.

**Important distinction:** HTTP availability and SSL certificate validity are independent. A URL can return an accepted HTTP response while its certificate is invalid, and a URL can have a valid certificate while its HTTP response is unhealthy. Review the Live and SSL columns separately.
### 5.9 Resources tab

The Resources area lists discovered Azure resources and may include resource name, type, and location. Use filters and grouping to narrow the inventory. Export requires the relevant resource export permission.


**Azure Resources: inventory and cost relationship.**

The Resources tab is an inventory view, not a general Azure resource-management console. Use it to identify discovered resources, search/filter the inventory, inspect resource type/location, and relate a resource to cost, alerts, security findings, and metric charts.

A newly created Azure resource may not appear until a successful resource synchronisation. A deleted resource may remain visible until inventory updates. Check the subscription's module sync status and last successful resource sync before escalating a mismatch.

resources.view controls inventory visibility; resources.export controls export; resources.sync controls synchronisation actions where exposed. These are separate from subscription visibility.
### 5.10 Metrics tab

The Metrics tab allows permitted users to add, edit, and remove metric charts.

- Select a resource.
- Provide a chart title (maximum 160 characters).
- Configure between 1 and 20 series.
- Select supported metrics and aggregation options.
- Choose a supported time range.

Available time ranges include:
- 15 minutes
- 30 minutes
- 1 hour
- 6 hours
- 12 hours
- 24 hours
- 7 days
- 30 days
- Custom start and end dates (displayed in IST)

The maximum query range is 93 days. Removing a chart removes it from the shared subscription view, so consider the effect on other viewers before deleting it.


**Metrics: configuring and managing charts.**

Metrics are configured for resources within a subscription; charts are not automatically created for every Azure metric.

Before creating a graph, confirm the target resource exists in the discovered inventory, the resource exposes the metric, the time range is supported, and the user has resources.metrics.manage.

The interface supports a chart title (maximum 160 characters), resource selection, and 1–20 series. Each series should represent a metric/aggregation combination that makes sense to compare. Avoid combining unrelated units unless the chart clearly distinguishes their scales.

Preset windows include 15 minutes, 30 minutes, 1 hour, 6 hours, 12 hours, 24 hours, 7 days, and 30 days. A custom range is available with date/time presentation in IST. The maximum query span is 93 days.

If no data appears, confirm that the resource emits the selected metric and that the requested time range overlaps available Azure Monitor data. Graphs are associated with the subscription and shared with authorised viewers. Deleting a graph removes it for other viewers too.
### 5.11 Subscription removal, recovery, and deletion

There are three distinct situations:

**A. Subscription disappears from a successful Azure inventory**

If a complete, successful discovery no longer includes a previously known subscription, CCOD marks it as pending removal and starts a 24-hour recovery window.

**B. Subscription reappears during the recovery window**

If the subscription is discovered again within that window, it is restored rather than archived.

**C. Subscription remains missing after the recovery window**

If it is still missing after 24 hours, it is archived. Archived subscriptions are hidden from normal active queries while related historical data is retained.

A failed, incomplete, or empty discovery run does not trigger this cleanup process. This protects the portal from interpreting a broken inventory run as proof that every subscription has disappeared.

The subscription status indicator distinguishes:
- Active
- Marked for removal
- Archived

**Manual deletion is different.** A direct delete from the application is a hard application-record deletion, not the 24-hour archive workflow. It has no portal undo. The lifecycle event is recorded as disconnected in the application event flow. Use manual deletion only when you are certain the record should be removed.

---

## 6. Users and invitations

### 6.1 Users list

The Users area can show:
- name;
- email address;
- User Groups;
- active/inactive state;
- activation date.

Users are created through invitations rather than a direct Create User action. The name and email are not editable through the normal user edit form; administrators can change account activation and group membership.

An inactive account cannot sign in.

### 6.2 Invite a user

The invitation workflow is:

1. Open User Invitations.
2. Enter the user's email address.
3. Submit the invitation.
4. Copy the generated registration link.
5. Share the link with the intended recipient through your approved communication channel.

Email addresses are normalised to lowercase and checked for availability. The registration link is one-time and expires after 24 hours.

The invitation workflow does not itself send an automatic email. The administrator is responsible for sharing the link.


**User Invitations: lifecycle and safe handling.**

The invitation form has one required field: Employee email address. It must be a valid email, is trimmed and converted to lowercase, and is checked against existing accounts/invitations.

The list shows invited email, creator (or Former user), created timestamp, expiry timestamp, status, and registered user after acceptance. It is sorted newest first.

The Copy link action is visible only for a pending invitation when the generated URL remains available in the current session. If it is not visible later, do not assume the invitation was deleted. Create a fresh invitation if the original link is no longer available and the original is no longer usable.

Treat the registration URL as a bearer credential: anyone possessing a valid link may attempt registration for the invited address. Share it only with the intended recipient. Revoking a pending invitation immediately invalidates the link and records who revoked it. Expiry is processed by the Laravel scheduler every five minutes, provided the scheduler is running.

| Issue | Action |
|---|---|
| Email rejected | Check spelling, whitespace, existing account, and pending invitation |
| Link unavailable | Check pending status/session; issue a new invitation if required |
| Link expired | Issue a new invitation |
| Link revoked | Confirm onboarding is still authorised before re-inviting |
| Registration blocked | Check token validity and rate limiting |
### 6.3 Registration

The invitee completes registration using:
- name;
- password (minimum 12 characters);
- password confirmation.

A successfully accepted invitation creates an active user account.

### 6.4 Invitation statuses

| Status | Meaning |
|---|---|
| Pending | Invitation has been created and has not been accepted |
| Accepted | Recipient completed registration |
| Revoked | Administrator revoked the pending invitation |
| Expired | Invitation passed its validity period |

Pending invitations can be revoked. Expired invitations are processed by the application's invitation-expiry command, which is configured to run every five minutes when the Laravel scheduler is operating.

### 6.5 Edit or delete a user

Administrators can activate/deactivate users and change their group membership.

Important deletion restrictions:
- You cannot delete your own account through this action.
- The last active Super Administrator cannot be deleted until another active Super Administrator exists.
- Deleting a user is permanent and removes that user's group assignments.

Deactivate an account instead of deleting it when the intention is only to suspend access.


**Users: account state and membership management.**

The user edit form intentionally disables name and email. The editable controls are the Active account toggle and User Groups assignment.

An active account can sign in subject to authentication and access requirements. An inactive account cannot sign in. Deactivation does not delete the user or their group relationships. Use it for temporary suspension.

The User Groups field is multi-select. Access and role are derived from those groups; the user form does not assign a role directly. After changing memberships, verify the group role, project scope, and resulting subscription navigation.

Deletion is permanent and removes group membership relationships. Deactivation is the safer reversible option. The currently authenticated user cannot delete their own account through the normal action, and the last active Super Administrator cannot be deleted. Maintain at least two active Super Administrator accounts.
### 6.6 Your Account/Profile page

The account area can show:
- profile and account status;
- previous login;
- session duration;
- active groups, roles, and projects;
- the ten most recent account activities.

It also provides password-change and access-request functions.

---

## 7. User Groups

User Groups are the main mechanism for granting project-scoped access.

### 7.1 Create or edit a group

The form includes:
- **Name:** required and unique; maximum 255 characters.
- **Role:** one active role.
- **Users:** one or more selected users.
- **Projects:** one or more selected projects.

The group list shows the group name, role, user count, project count, and creation date.


**User Groups: detailed access design.**

| Field | Requirement and meaning |
|---|---|
| Group name | Required, unique, maximum 255 characters |
| Role | Required; one active role |
| Users | Multiple users; selected users become members |
| Projects | Multiple projects; members receive the group role on those projects |

The visible selectors do not enforce a minimum number of users or projects. A group with no users or no projects may therefore exist without granting useful project access.

Design groups around stable duties and project scope, not one group per person. Before saving an edit, compare users added/removed, role changes, and projects added/removed. A single group edit can affect many users.
### 7.2 What happens when a group changes

Changes to group membership, the group's role, or its project associations trigger mandatory in-app notifications to affected group members.

Review the group carefully before saving:
- changing the role changes what all group members can do;
- adding a project expands the scope of the group's access;
- removing a project can remove access for all members who depended on that group/project association;
- adding or removing a user changes who receives the group's permissions.

### 7.3 Delete a group

Deleting a group detaches its users and projects and deletes the group itself. It does not delete the users or projects. Members lose the access that depended on the deleted group.

---

## 8. Roles and Permissions

Roles define what a user can do. User Groups assign a role to their members and determine the project scope.

### 8.1 Create or edit a role

The role editor includes:
- role name;
- suggested slug;
- description;
- active/inactive toggle;
- searchable permission categories and individual permissions.

The slug uses letters, numbers, and hyphens. Selecting an action permission automatically selects its corresponding view permission where the application defines that relationship.


**Roles & Permissions: field-by-field guide.**

| Field | Behaviour |
|---|---|
| Name | Required, maximum 255 characters, unique |
| Slug | Required, letters/numbers/hyphens, maximum 255 characters, unique |
| Description | Optional explanatory text |
| Active | Defaults on; controls availability for new group assignment and active access |
| System role | Managed internally; not an ordinary editable setting |

The slug is suggested from the role name when blank and can be changed to another valid unique value. Permissions are grouped into searchable categories with bulk selection. Selecting an action permission automatically adds its corresponding view permission where a dependency is defined.

The Tickets category is skipped in the current role form and the Tickets tab is hidden in the subscription page. Do not describe Tickets as usable client-portal functionality for this source version.

**Safe role-change procedure**

1. Review the role's current permissions.
2. Identify all groups that use the role.
3. Identify capabilities being added or removed.
4. Apply the change.
5. Confirm the role remains active.
6. Test with a representative non-Super-Admin account.
7. Verify menu visibility and subscription scope.

A Super Administrator account is unsuitable for testing ordinary role behaviour because the global override can mask missing permissions.
### 8.2 Permission categories

The managed client permission catalogue includes:

| Area | Permission slugs |
|---|---|
| Documentation | `documentation.view`, `documentation.restricted.view`, `documentation.create`, `documentation.edit`, `documentation.delete` |
| Subscriptions | `subscriptions.view`, `subscriptions.edit`, `subscriptions.delete`, `subscriptions.sync` |
| Alerts | `alerts.view`, `alerts.export`, `alerts.sync` |
| Projects | `projects.view`, `projects.create`, `projects.edit`, `projects.delete` |
| Cost | `cost.view`, `cost.breakdown.view`, `cost.export`, `cost.settings.manage` |
| Resources | `resources.view`, `resources.export`, `resources.sync` |
| Metrics | `resources.metrics.view`, `resources.metrics.manage` |
| Security | `security.view`, `security.export`, `security.sync` |
| URLs | `urls.view`, `urls.create`, `urls.edit`, `urls.delete`, `urls.export` |
| Roles | `roles.view`, `roles.create`, `roles.edit`, `roles.delete` |
| Users | `users.view`, `users.invitations.create`, `users.edit`, `users.delete` |
| Business Units | `business_units.view`, `business_units.create`, `business_units.edit`, `business_units.delete` |
| Access Requests | `users.access_requests.view`, `users.access_requests.decide` |
| Notifications | `notifications.rules.manage`, `notifications.webhooks.manage` |

Ticket permissions also exist in the managed permission catalogue (`tickets.view`, `tickets.create`, `tickets.update`, `tickets.assign`, `tickets.close`, `tickets.export`), but the corresponding client UI/tab is hidden/commented out in the reviewed source. Do not promise that ticket management is available in the current portal.

Some system-level permissions are not ordinary custom-role checkboxes.

### 8.3 Role restrictions

- System roles cannot be deleted.
- A role cannot be deleted while one or more User Groups use it.
- An inactive role is not available for new group selection.
- Existing memberships under an inactive role do not grant active access.
- The `super_admin` role grants all managed client-portal permissions globally.

---

## 9. Access Requests

Access Requests let a user request membership in a User Group.

### 9.1 What the requester chooses

The requester selects:
- User Group;
- permanent or time-bound access;
- expiry date/time when time-bound;
- reason for the request (required).

The requested role and project scope come from the selected group; the requester does not independently choose permissions.

A user cannot request a group they already belong to actively. Duplicate pending requests for the same group are not allowed.

### 9.2 Who can decide

- A Developer can approve any request.
- A Super Administrator can approve requests other than their own.
- Other administrators need `users.access_requests.decide` and overlapping project scope.
- A requester cannot approve their own request.

### 9.3 Approve or reject

When approving:
1. Review the requested group and reason.
2. Choose permanent or time-bound access.
3. If time-bound, set a future expiry.
4. Add an optional comment.
5. Approve.

Approval creates the group membership. Rejection requires a reason. Only pending requests can be decided.

The requester receives a mandatory in-app notification of the decision.

---


**Access Requests: full decision workflow.**

The Access Requests table shows requester, requested User Group, requested role, status, and submission time. It is sorted newest first and can be filtered by status.

The list is scoped: requesters can see their own requests; approvers can see requests they may decide; users with users.access_requests.view can see the broader list; active Developer identities can see all requests.

The detail page separates requester identity, group, requested role, original duration/expiry, submission time, status, reason, workflow timeline, actual approved duration/expiry, decision-maker, decision time, and approval comment. Original requested expiry and actual approved expiry may differ because an approver can change the duration.

Approve is available only while pending and to an eligible approver. The approver selects Permanent or Time-bound. Time-bound approval requires a future expiry; approval comment is optional. Approval adds the requester to the requested group. Reject requires a reason. Completed requests no longer show decision actions.

| Issue | Explanation/action |
|---|---|
| Group cannot be requested | Check active account, group availability, and existing active membership |
| Duplicate request blocked | A pending request for that group already exists |
| Approve action missing | Request is no longer pending or current account is not eligible |
| Self-approval blocked | Requester cannot approve their own request |
| Expiry rejected | Select a future date/time |
| Access not visible after approval | Check active user, effective membership, active role, and project assignment |
## 10. Notifications

### 10.1 In-app notification inbox

The Notifications area provides an in-app inbox. Users can mark an individual notification as read or mark all notifications as read.

The browser's periodic refresh/polling updates the inbox display. It is not itself a business event and should not be confused with the schedule that collects Azure data.


**Notifications: inbox, mandatory events, and manual messages.**

The Notifications page displays notifications delivered to the signed-in user. An item can contain title, message, type/severity, timestamp, and optional action link. Marking an item read changes its read state; it does not change the underlying Azure alert, security finding, or URL state. Mark-all-read applies to the current user's inbox.

Some events generate mandatory in-app notifications regardless of configurable Notification Rules. Disabling a configurable rule does not necessarily disable system-managed access-request or group-change notifications.

The Send Notification page is a Developer Panel page, not a normal Super Administrator client-portal tool in this branch. It supports title (150 characters), message (2,000 characters), type, severity, optional action label (80 characters), optional URL (2,048 characters), and audience selection (all active users, selected User Groups, or selected active users). Do not direct a client Super Administrator to this page unless they also have a separate active Developer identity.
### 10.2 Mandatory in-app notifications

The following notifications are application-managed and are not dependent on creating a configurable Notification Rule:

| Event | Intended recipients |
|---|---|
| Access request submitted | Eligible approvers |
| Access request accepted | Requester |
| Access request rejected | Requester |
| Subscription added by inventory discovery | Super Administrator users |
| Subscription removed by inventory lifecycle | Super Administrator users |
| User Group role changed | Members of the affected group |
| Project added to a User Group | Members of the affected group |
| Project removed from a User Group | Members of the affected group |
| Subscription assigned to a project | Users receiving access through that project |
| Subscription removed from a project | Users receiving access through that project |
| Azure synchronisation failed | All active users |

These mandatory in-app notifications are separate from configurable notification rules. Configurable rules do not replace or suppress these mandatory notifications. A webhook rule may separately be configured for a corresponding event when that event is available in the configurable event catalogue.

### 10.3 Notification channels

The configurable rule form supports:
- In-app
- Webhook

An email channel is not present in the reviewed Notification Rule form.

---

## 11. Notification Rules

Notification Rules let administrators define event-driven messages, choose recipients or webhook destinations, add conditions, and customise the title/message.

### 11.1 Create a rule

The rule form includes:

| Field | Description |
|---|---|
| Name | Optional; maximum 150 characters |
| Description | Optional; maximum 2,000 characters |
| Event | Required event that triggers evaluation |
| Channel | In-app or Webhook |
| Enabled | Toggle; new rules default to disabled |

A disabled rule does not run. Enable it after reviewing its audience, conditions, and content.


**Notification Rules: detailed configuration.**

**Rule details**

- **Rule name:** maximum 150 characters; identifies the rule and does not become notification content.
- **Rule description:** optional; maximum 2,000 characters.
- **Event:** required; selected from the event catalogue.
- **Delivery channel:** In-app notification or Webhook.
- **Enable rule:** defaults off for a new rule.

Changing the event resets the conditions and loads that event's default notification content. Review title/message after changing the event.

**Recipients and conditions**

The recipient selector supports the audience modes exposed by the form, including all active users, selected users, or User Groups. Webhook delivery uses enabled destination records. Confirm that the audience/destinations match the chosen channel.

Conditions can restrict a rule to matching event data. Supported operators include existence checks, equality/inequality, contains/not-contains, membership checks, and numeric/date comparisons where applicable.

- **All:** every condition must match.
- **Any:** at least one condition must match.

Use exact flat field names from the event catalogue, such as subscription_name. Do not use nested expressions such as context.subscription_name. Use numeric operators only with numeric fields and date comparisons only with date/time fields.

**Message and placeholders**

Available placeholders depend on the selected event. Use only fields listed for that event; a field absent from the event payload may render blank. Keep messages actionable and avoid secrets, tokens, or sensitive personal information.

Types include General, Announcement, Maintenance, Alert, and Action required. Severity options include Information, Success, Warning, and Critical. Optional action label is limited to 80 characters and action URL to 2,048 characters.

**Test and activation**

A test queues a test event/delivery; it does not prove the recipient saw the message or a remote endpoint accepted it.

1. Create the rule disabled.
2. Select event and channel.
3. Confirm recipients/destinations.
4. Add simple conditions first.
5. Validate placeholders.
6. Test and inspect delivery.
7. Enable the rule.
8. Review the first live delivery.
### 11.2 In-app audience

For the In-app channel, recipients can be:
- all active users;
- selected User Groups;
- selected individual users.

Group/user targeting uses active memberships. When selected groups or users are used, at least one recipient selection is required.

### 11.3 Webhook destinations

For the Webhook channel, select one or more enabled webhook destinations. A rule can deliver independently to multiple selected destinations.

### 11.4 Conditions

Conditions narrow the events that cause a rule to run.

- **All conditions:** every condition must match (AND).
- **Any condition:** at least one condition must match (OR).
- **No conditions:** the rule matches every occurrence of the selected event.

Available operators:
- Exists
- Does not exist
- Equals
- Does not equal
- Contains
- Does not contain
- Is one of

For numeric and date fields, additional operators are available:
- Greater than
- Greater than or equal
- Less than
- Less than or equal

Changing the selected event clears existing conditions and loads the defaults for the new event. Recheck conditions after changing an event.

### 11.5 Rule content

| Field | Limit / choices |
|---|---|
| Title | Required; maximum 150 characters |
| Message | Required; maximum 2,000 characters |
| Type | General, Announcement, Maintenance, Alert, Action |
| Severity | Information, Success, Warning, Critical |
| Action label | Optional; maximum 80 characters |
| Action URL | Optional; maximum 2,048 characters |

### 11.6 Placeholders

Placeholders insert event values into the title and message. The supported format is a flat field name inside braces.

Examples:
- `{subscription_name}`
- `{user_email}`
- `{severity}`
- `{occurred_at}`
- `{error_summary}`

Use the exact field names listed for the selected event. Although some helper text may suggest a nested `{context.key}` form, the renderer resolves flat keys; use `{subscription_name}`, not `{context.subscription_name}`.

If an event does not provide a field, the placeholder may be blank. Test important rules before enabling them broadly.

### 11.7 Rule list and test delivery

The rule list can show rule, event, enabled state, channel, audience, destinations, severity, and last updated time. It supports enabled/disabled filtering and XLSX export.

A webhook test action queues a sample event. A successful queue operation confirms that the test was accepted for processing; it does **not** prove that the remote service accepted or displayed the message. Review delivery history for the actual outcome.

---

## 12. Configurable notification event catalogue

The reviewed rule selector contains the following configurable event keys and fields. Field names are case-sensitive in practice: copy them exactly into placeholders and conditions.

### 12.1 Server

| Event key | Available fields |
|---|---|
| `server.started` | `server_boot_time`, `iis_status`, `iis_started_at`, `php_status`, `php_started_at`, `mysql_status`, `mysql_started_at`, `queue_status`, `queue_started_at` |

### 12.2 Users

| Event key | Available fields |
|---|---|
| `user.created` | `user_id`, `user_name`, `user_email`, `user_status`, `role_name`, `occurred_at` |
| `user.activated` | `user_id`, `user_name`, `user_email`, `occurred_at` |
| `user.deactivated` | `user_id`, `user_name`, `user_email`, `occurred_at` |
| `user.deleted` | `user_id`, `user_name`, `user_email`, `occurred_at` |
| `user.logged_in` | `user_id`, `user_name`, `user_email`, `ip_address`, `occurred_at` |
| `user.group_added` | `user_id`, `user_name`, `user_email`, `group_id`, `group_name`, `occurred_at` |
| `user.group_removed` | `user_id`, `user_name`, `user_email`, `group_id`, `group_name`, `occurred_at` |
| `user.invitation_sent` | `user_id`, `user_name`, `user_email`, `invitation_expires_at`, `occurred_at` |

### 12.3 Subscriptions

| Event key | Available fields |
|---|---|
| `subscription.added` | `subscription_id`, `subscription_name`, `tenant_id`, `subscription_state`, `authorization_source`, `occurred_at` |
| `subscription.removed` | `subscription_id`, `subscription_name`, `tenant_id`, `subscription_state`, `authorization_source`, `occurred_at` |
| `subscription.project_assigned` | `subscription_id`, `subscription_name`, `project_id`, `project_name`, `occurred_at` |
| `subscription.project_removed` | `subscription_id`, `subscription_name`, `project_id`, `project_name`, `occurred_at` |
| `subscription.credentials_expired` | `subscription_id`, `subscription_name`, `credential_type`, `expires_at`, `occurred_at` |

### 12.4 Projects

| Event key | Available fields |
|---|---|
| `project.created` | `project_id`, `project_name`, `description`, `occurred_at` |
| `project.deleted` | `project_id`, `project_name`, `occurred_at` |
| `project.group_added` | `project_id`, `project_name`, `group_id`, `group_name`, `occurred_at` |
| `project.group_removed` | `project_id`, `project_name`, `group_id`, `group_name`, `occurred_at` |

### 12.5 Business Units

| Event key | Available fields |
|---|---|
| `business_unit.created` | `business_unit_id`, `business_unit_name`, `occurred_at` |
| `business_unit.deleted` | `business_unit_id`, `business_unit_name`, `occurred_at` |

### 12.6 User Groups

| Event key | Available fields |
|---|---|
| `user_group.created` | `group_id`, `group_name`, `role_name`, `occurred_at` |
| `user_group.deleted` | `group_id`, `group_name`, `occurred_at` |
| `user_group.role_changed` | `group_id`, `group_name`, `old_role`, `new_role`, `occurred_at` |

### 12.7 Azure synchronisation and inventory

| Event key | Available fields |
|---|---|
| `sync.started` | `run_id`, `sync_started_at` |
| `azure.sync.failed` | `run_id`, `failed_at`, `error_summary`, `failed_modules`, `failed_module_errors`, `occurred_at` |
| `sync.completed` | `run_id`, `overall_status`, `sync_started_at`, `completed_at`, `duration`, `duration_seconds`, `subscriptions_status`, `resources_status`, `costs_status`, `security_status`, `alerts_status`, `web_urls_status`, `failed_modules`, `successful_modules`, `error_summary`, `report_url` |
| `azure.resource.discovered` | `resource_id`, `resource_name`, `resource_type`, `resource_group`, `subscription_id`, `subscription_name`, `location`, `occurred_at` |
| `azure.resource.deleted` | `resource_id`, `resource_name`, `resource_type`, `resource_group`, `subscription_id`, `subscription_name`, `location`, `occurred_at` |
| `azure.alert.detected` | `alert_id`, `alert_name`, `severity`, `status`, `resource_id`, `resource_name`, `subscription_id`, `subscription_name`, `occurred_at` |
| `azure.recommendation.detected` | `recommendation_id`, `recommendation_name`, `category`, `severity`, `resource_id`, `resource_name`, `subscription_id`, `subscription_name`, `occurred_at` |
| `azure.recommendation.removed` | `recommendation_id`, `recommendation_name`, `category`, `severity`, `resource_id`, `resource_name`, `subscription_id`, `subscription_name`, `occurred_at` |
| `azure.alert.resolved` | `alert_id`, `alert_name`, `severity`, `status`, `resource_id`, `resource_name`, `subscription_id`, `subscription_name`, `occurred_at` |
| `azure.security_score.decreased` | `subscription_id`, `subscription_name`, `previous_score`, `current_score`, `score_delta`, `severity`, `occurred_at` |
| `azure.security_score.improved` | `subscription_id`, `subscription_name`, `previous_score`, `current_score`, `score_delta`, `occurred_at` |
| `azure.budget.threshold_reached` | `budget_id`, `budget_name`, `subscription_id`, `subscription_name`, `actual_cost`, `budget_amount`, `threshold_percent`, `currency`, `occurred_at` |

### 12.8 Web URL monitoring

| Event key | Available fields |
|---|---|
| `web_url.ssl.expiring` | `web_url_id`, `url`, `domain`, `subscription_id`, `subscription_name`, `certificate_expires_at`, `days_until_expiry`, `severity`, `occurred_at` |
| `web_url.down` | `subscription_id`, `subscription_name`, `web_url_id`, `url`, `domain`, `http_status`, `response_time_ms`, `checked_at`, `occurred_at` |
| `web_url.deactivated` | `web_url_id`, `url`, `domain`, `subscription_id`, `subscription_name`, `occurred_at` |
| `web_url.activated` | `web_url_id`, `url`, `domain`, `subscription_id`, `subscription_name`, `occurred_at` |
| `web_url.ssl.expired` | `web_url_id`, `url`, `domain`, `certificate_expires_at`, `days_since_expiry`, `occurred_at` |
| `web_url.ssl.renewed` | `web_url_id`, `url`, `domain`, `previous_expires_at`, `certificate_expires_at`, `occurred_at` |
| `web_url.recovered` | `subscription_id`, `subscription_name`, `web_url_id`, `url`, `domain`, `http_status`, `response_time_ms`, `checked_at`, `occurred_at` |

### 12.9 Internal access-request events

The following events are used for mandatory access-request notifications and are **not** part of the configurable 42-event selector described above:

| Event key | Available fields | Recipients |
|---|---|---|
| `access_request.submitted` | `request_id`, `user_id`, `user_name`, `user_group_id`, `user_group_name`, `occurred_at` | Eligible approvers |
| `access_request.accepted` | `request_id`, `user_id`, `user_group_id`, `user_group_name`, `occurred_at` | Requester |
| `access_request.rejected` | `request_id`, `user_id`, `user_group_id`, `user_group_name`, `occurred_at` | Requester |

### 12.10 Common values for conditions

The following values are useful when constructing conditions:

| Field family | Values / guidance |
|---|---|
| `user_status` | `ACTIVE`, `INACTIVE` |
| `subscription_state` | `Enabled`, `Warned`, `PastDue`, `Disabled`, `Deleted` |
| `authorization_source` | `RoleBased`, `Legacy` |
| Overall/module sync status | `SUCCESS`, `FAILED` |
| Azure Monitor alert severity | `Sev0`, `Sev1`, `Sev2`, `Sev3`, `Sev4` |
| Security-score decrease / SSL-expiry severity | `REMINDER`, `ATTENTION`, `WARNING`, `CRITICAL` |
| General severity | `CRITICAL`, `HIGH`, `MEDIUM`, `LOW`, `INFO` |
| Alert/status fields | `ACTIVE`, `RESOLVED`, `DISMISSED` |

Numeric condition fields include `duration_seconds`, `previous_score`, `current_score`, `score_delta`, `actual_cost`, `budget_amount`, `threshold_percent`, `days_until_expiry`, `days_since_expiry`, `http_status`, and `response_time_ms`.

Date/time condition fields include `occurred_at`, `sync_started_at`, `failed_at`, `completed_at`, `expires_at`, `invitation_expires_at`, `certificate_expires_at`, `previous_expires_at`, `checked_at`, `server_boot_time`, and service start timestamps.

Array fields include `failed_modules` and `successful_modules`.

---

## 13. Webhook Destinations

Webhook Destinations define where Webhook notification rules send messages.

### 13.1 Destination types

The destination form supports:
- Microsoft Teams channel;
- Microsoft Teams chat;
- Generic HTTPS JSON endpoint.

### 13.2 Create or edit a destination

Fields include:
- **Name:** required; maximum 120 characters.
- **Description:** optional; maximum 1,000 characters.
- **Type:** one of the supported destination types.
- **URL:** HTTPS URL; maximum 2,048 characters.
- **Enabled:** toggle, enabled by default for a new destination.

The URL must use HTTPS and a valid hostname. IP-literal hosts are rejected. Destination URLs are stored encrypted.


**Webhook Destinations: security and operations.**

| Field | Requirement |
|---|---|
| Name | Required, maximum 120 characters |
| Description | Optional, maximum 1,000 characters |
| Destination type | Teams channel, Teams chat, or Generic HTTPS JSON |
| Webhook URL | Required valid URL; HTTPS only |
| Enabled | Defaults on for a new destination |

The URL is masked by default and can be revealed for review. It is stored encrypted. Hostname validation rejects IP-literal endpoints. Redirects are not followed.

The destination list shows name, description, type, enabled state, last delivery status, last error, and last sent timestamp. Delivery is queued for the worker and allows up to three attempts. Queue acceptance is not successful HTTP delivery.

When delivery fails, check destination enabled state, URL scheme/hostname, whether the remote service rotated the URL, queue worker health, HTTP status/error, and rate limiting. Teams destinations use a Teams-oriented card format. Generic endpoints receive JSON containing event_key, title, message, and context.

Treat webhook URLs as secrets. Do not paste them into tickets, chat, screenshots, or documentation. Rotate the remote webhook if exposure is suspected.
### 13.3 Delivery behaviour and history

The destination list shows name, description, type, enabled state, and last delivery status/error/time.

Delivery history can show:
- success, retrying, or failed status;
- HTTP status;
- attempt count;
- error information;
- whether the delivery was a test.

The default maximum attempt count is three. Redirects are not followed. The queue worker must be running for queued deliveries to be processed.

A Webhook rule can target multiple destinations; each destination is queued independently.

### 13.4 Payload format

Generic HTTPS destinations receive a JSON payload with:
- `event_key`
- `title`
- `message`
- `context`

Microsoft Teams destinations use an Adaptive Card-style message.

A test being queued is not proof of delivery. Check the destination's delivery history and remote endpoint response.

---

## 14. Synchronisation and scheduled jobs

There are two separate scheduling mechanisms in the reviewed repository. Do not confuse them.

### 14.1 Laravel scheduler entries

The Laravel schedule declares:

| Command | Declared schedule |
|---|---|
| `azure:sync-costs` | Daily at 00:10 |
| `azure:sync-security` | Daily at 00:20 |
| `azure:sync-alerts` | Daily at 00:30 |
| `invitations:expire` | Every five minutes |

These entries only run if the Laravel scheduler itself is being invoked by the server's scheduler/cron mechanism.

### 14.2 Unified Windows synchronisation runner

The repository contains `scripts/scheduler/sync-all.php`, which runs modules sequentially in this order:

1. Subscriptions — `sync-subscriptions.php`
2. Resources — `sync-resources.php`
3. Costs — `sync-costs.php`
4. Security — `sync-security.php`
5. Alerts — `sync-alerts.php`
6. Web URLs — `check-web-urls.php`

The runner records elapsed time per module and produces HTML and JSON reports. It emits synchronisation start/completion events and failure notifications.

**Important schedule limitation:** The repository contains a task-registration script that creates a server-start task (ONSTART) with a two-minute delay. The reviewed repository does not define a recurring repeat interval for the unified runner. The actual recurring trigger/frequency must be checked in Windows Task Scheduler on the deployed server. Do not infer it from the script or from the browser's refresh interval.


**Synchronisation modules and freshness reference.**

The unified Windows runner executes these modules sequentially:

| Order | Module | Main purpose | Common stale-data symptom |
|---:|---|---|---|
| 1 | Subscriptions | Discover subscriptions and lifecycle changes | New/missing subscription not reflected |
| 2 | Resources | Discover Azure resources | Resource list outdated |
| 3 | Costs | Collect cost and billing data | Cost cards/history/forecast stale |
| 4 | Security | Collect scores and assessments | Score/recommendations stale |
| 5 | Alerts | Import Azure Monitor alerts | Alert table/counts stale |
| 6 | Web URLs | Probe endpoints and SSL state | HTTP/SSL status stale |

The runner produces JSON/HTML reports and tracks elapsed time per module. A module may fail while others succeed; inspect per-module results rather than treating the run as one undifferentiated status.

The Laravel scheduler separately declares costs at 00:10, security at 00:20, alerts at 00:30, and invitation expiry every five minutes. The Windows runner and Laravel scheduler are separate execution paths. Verify actual server triggers and avoid overlapping copies of the same module.
### 14.3 Other available commands

| Command | Purpose / note |
|---|---|
| `azure:sync-subscriptions` | Subscription discovery/synchronisation |
| `azure:sync-resources` | Resource synchronisation |
| `subscriptions:check-web-urls` | Web URL checking |
| `alerts:import {file}` | Manual alert CSV import |
| `notifications:cleanup` | Removes older notifications and selected queue/failed-job history using a seven-day cutoff |

The repository does not declare a schedule for `notifications:cleanup` in the reviewed Laravel schedule file. Its actual execution frequency is therefore not established by that file.

### 14.4 Interpreting a synchronisation failure

A failed or incomplete inventory run must not be treated as proof that subscriptions have been removed. The subscription cleanup workflow deliberately skips cleanup when discovery is failed, incomplete, or empty.

When a sync failure notification arrives:
1. Note the run identifier and failed modules.
2. Review the error summary and module-specific errors.
3. Check the synchronisation report if a report URL is provided.
4. Confirm whether the next run succeeds before assuming the Azure inventory has changed.
5. Escalate persistent failures to the team responsible for the sync environment.

---

## 15. Documentation and account security

### 15.1 Documentation area

The client Documentation resource is permission-controlled. Relevant permissions include:
- `documentation.view`
- `documentation.restricted.view`
- `documentation.create`
- `documentation.edit`
- `documentation.delete`

PDF export uses the application's established document template.


**Documentation: authoring and reading pages.**

The Documentation list shows title, author, created date, and last-updated date. It supports title search and sorting. The normal list exposes View; creation/editing depends on documentation permissions.

The form contains:
- **Document title:** required, maximum 255 characters.
- **Page URL/slug:** required, unique, maximum 255 characters.
- **Content:** required rich-text content.

Changing the title suggests a slug from the title. Review the slug before saving because it is the URL-friendly identifier and may be linked elsewhere.

The editor provides rich-text formatting, image attachments, image alignment/float, font sizing, and preview. Image attachments use the public documentation-images storage location. Do not upload confidential material unless its access and storage exposure have been reviewed.

Documentation permissions distinguish general viewing from restricted-document viewing. A user may see the Documentation area but not every restricted page. Check documentation.restricted.view if a restricted page is unavailable. Authenticated PDF export is available for documentation records.
### 15.2 Multi-factor authentication

Client accounts are required to use authenticator-based MFA as part of the account sign-in experience. Global MFA challenge controls and resetting another user's MFA are Developer Panel functions, not ordinary Super Administrator actions.

If a user cannot complete MFA, follow the organisation's support/escalation process rather than expecting a client Super Administrator menu option to reset the authenticator.

---


**Profile, password, and MFA.**

The Profile page is the signed-in user's personal account area. It may display account state, last login/session information, active groups, roles, projects, and recent activity. It is not a substitute for reviewing another user's record.

The application provides separate password-management routes for the client and Developer panels. Forgot-password and password-change requests are rate-limited. Use the correct panel-specific flow and follow organisational password policy.

The client panel requires authenticator-based MFA. Complete enrolment and retain recovery options securely. Do not share one-time codes or recovery material. Global MFA settings and administrative reset controls are Developer Panel features; a client Super Administrator should escalate another user's MFA lockout through the designated support process.
## 16. Audit information and retention

The client portal records selected administrative and lifecycle events, but the full Audit Logs resource is in the Developer Panel. A Super Administrator should not assume that the client portal exposes every internal audit record.

The Developer Panel also contains operational log and maintenance controls. Queue administration, failed-job administration, database browsing, and server maintenance controls are not ordinary client Super Administrator functions.

The `notifications:cleanup` command uses a seven-day cutoff for the records it cleans, but the reviewed Laravel schedule does not establish how often that command is run. Do not promise a retention schedule beyond the configured command behaviour without checking the live deployment.

---

## 17. Practical administration workflows

### 17.1 Onboard a new team member

1. Confirm the correct Business Unit and Project already exist.
2. Identify the least-privileged role the user needs.
3. Create or select a User Group with that role and project scope.
4. Invite the user and share the one-time registration link.
5. Add the user to the appropriate group.
6. Ask the user to complete registration and authenticator enrolment.
7. Verify that the user can see only the intended project/subscription scope.

### 17.2 Grant temporary access

1. Ask the user to submit an Access Request for the appropriate group.
2. Review the reason and requested group.
3. Approve with a future expiry date.
4. Verify that the requester receives the decision notification.
5. Recheck access after expiry if the user reports an issue.

### 17.3 Add a newly discovered subscription to a project

1. Wait for successful Azure discovery to make the subscription available.
2. Locate the subscription in the subscription list.
3. Edit the intended Project.
4. Add the subscription and an appropriate environment tag if useful.
5. Save and verify the subscription appears under the intended project.
6. Review which User Groups are attached to that project.

### 17.4 Create a targeted alert notification

1. Create a Notification Rule.
2. Select the appropriate Azure event.
3. Choose In-app or Webhook.
4. Select the intended audience or enabled destinations.
5. Add conditions using the exact event field names.
6. Write a concise title and message with flat placeholders.
7. Keep the rule disabled while reviewing it.
8. Test the webhook if applicable and inspect delivery history.
9. Enable the rule and monitor the first real event.

### 17.5 Remove a user safely

1. Review the user's active group memberships.
2. If access should be suspended temporarily, deactivate the account.
3. If the user should be removed permanently, confirm that deletion is intended.
4. Ensure another active Super Administrator exists before attempting to delete a Super Administrator.
5. Delete only after confirming the impact on group membership.

### 17.6 Remove a project safely

1. Review the subscriptions assigned to the project.
2. Review User Groups attached to the project.
3. Identify users who would lose access through those group/project associations.
4. Reassign subscriptions or group scope if needed.
5. Delete the project only after confirming the impact.

---


**Administrator handover and recurring review checklist.**

**Daily**
- Review Dashboard changes in cost, alert severity, security posture, and URL availability.
- Review recent notifications and follow up critical items.
- Review sync failure notifications and run reports.
- Review pending Access Requests.
- Check expected webhook deliveries for recent success.

**Weekly**
- Review active users and User Group memberships.
- Review pending invitations and revoke those no longer needed.
- Review temporary access approaching expiry.
- Review enabled Notification Rules and destinations.
- Review inactive monitored URLs.
- Review repeated sync failures and unresolved Azure findings.

**Monthly**
- Review role permissions and group/project scope with owners.
- Confirm Business Unit and Project structure remains accurate.
- Review cost trends, budgets, forecasts, and resource cost drivers.
- Review security score history and high-severity assessments.
- Confirm at least two active Super Administrator accounts remain available.
- Validate scheduler and queue-worker health with the operations owner.

**Before a high-impact change**
Identify affected users/groups/projects/subscriptions, record the current state where possible, confirm the intended result with the owner, apply one logical change at a time, verify with a non-Super-Admin test account where relevant, and communicate the change.
## 18. Important distinctions and common misunderstandings

| Do not confuse | Correct interpretation |
|---|---|
| Business Unit deletion and Project deletion | Deleting a Business Unit leaves projects in place and clears their Business Unit association. Deleting a Project removes its subscription/group associations. |
| Project tags and permissions | Tags are labels; project/group assignments control access. |
| Subscription archive and manual delete | Archive is a 24-hour inventory lifecycle process that retains related data; direct delete is a hard application-record deletion. |
| UI refresh and sync schedule | Browser refresh updates display; scheduled jobs collect data. |
| Webhook test queued and webhook delivered | Queue acceptance is not remote delivery confirmation. Check delivery history. |
| Mandatory in-app notification and configurable rule | Mandatory events are application-managed; configurable rules are an additional event/channel mechanism. |
| Super Administrator and Developer | Super Admin is global within the managed client portal; Developer Panel capabilities are separate. |
| Role name and actual permissions | Permission selection determines allowed actions. |
| URL active toggle and immediate health | Active controls whether monitoring is enabled; status depends on the monitoring check and its latest data. |

---


**What is not a Super Administrator module.**

The separate Developer Panel contains features that are not ordinary client portal administration. Examples include global styling/branding, global tab access, global MFA administration, developer accounts and invitations, database table browser, application log controls, maintenance mode, queue and failed-job administration, developer audit logs, developer-only reports/report history, system-wide notification dispatch, and some system documentation controls.

An active Developer identity can see additional pages, but that access is separate from the user's Super Administrator role. Do not grant or assume Developer access merely to complete client portal administration.
## Appendix A. Quick reference: irreversible or access-impacting actions

| Action | Effect |
|---|---|
| Delete Business Unit | Removes the Business Unit; projects remain and are detached |
| Delete Project | Removes project; subscription and group-project assignments are detached |
| Delete Subscription directly | Hard-deletes the application subscription record; no portal undo |
| Inventory removal | Marks pending removal for 24 hours, then archives if still absent from complete successful discovery |
| Delete User Group | Deletes the group and detaches users/projects; users and projects remain |
| Delete User | Permanently deletes user and group assignments |
| Deactivate User | Prevents sign-in without deleting the account |
| Deactivate Role | Prevents new selection; existing memberships under it no longer grant active access |
| Delete Role | Blocked while any User Group uses it; system roles cannot be deleted |
| Remove a metric chart | Removes the shared chart from the subscription view |

## Appendix B. Permission reference

For convenience, the client-managed permission slugs found in the reviewed source are listed below.

- **Documentation:** `documentation.view`, `documentation.restricted.view`, `documentation.create`, `documentation.edit`, `documentation.delete`
- **Subscriptions:** `subscriptions.view`, `subscriptions.edit`, `subscriptions.delete`, `subscriptions.sync`
- **Alerts:** `alerts.view`, `alerts.export`, `alerts.sync`
- **Projects:** `projects.view`, `projects.create`, `projects.edit`, `projects.delete`
- **Cost:** `cost.view`, `cost.breakdown.view`, `cost.export`, `cost.settings.manage`
- **Resources:** `resources.view`, `resources.export`, `resources.sync`
- **Metrics:** `resources.metrics.view`, `resources.metrics.manage`
- **Security:** `security.view`, `security.export`, `security.sync`
- **Tickets (UI not exposed in reviewed client panel):** `tickets.view`, `tickets.create`, `tickets.update`, `tickets.assign`, `tickets.close`, `tickets.export`
- **URLs:** `urls.view`, `urls.create`, `urls.edit`, `urls.delete`, `urls.export`
- **Roles:** `roles.view`, `roles.create`, `roles.edit`, `roles.delete`
- **Users:** `users.view`, `users.invitations.create`, `users.edit`, `users.delete`
- **Business Units:** `business_units.view`, `business_units.create`, `business_units.edit`, `business_units.delete`
- **Access Requests:** `users.access_requests.view`, `users.access_requests.decide`
- **Notifications:** `notifications.rules.manage`, `notifications.webhooks.manage`


**Client portal permissions: practical matrix.**

| Permission | What it allows |
|---|---|
| subscriptions.view | Open assigned subscription pages |
| subscriptions.edit / subscriptions.delete / subscriptions.sync | Edit, delete, or synchronise subscription data where exposed |
| cost.view / cost.breakdown.view / cost.export / cost.settings.manage | View cost, resource breakdown, export, or manage cost settings |
| alerts.view / alerts.export / alerts.sync | View, export, or synchronise alerts |
| security.view / security.export / security.sync | View, export, or synchronise security data |
| resources.view / resources.export / resources.sync | View, export, or synchronise resource inventory |
| resources.metrics.view / resources.metrics.manage | View or manage metric charts |
| urls.view / urls.create / urls.edit / urls.delete / urls.export | View and manage monitored URLs |
| projects.view / projects.create / projects.edit / projects.delete | View and manage Projects |
| business_units.view / business_units.create / business_units.edit / business_units.delete | View and manage Business Units |
| users.view / users.invitations.create / users.edit / users.delete | View users, invite, edit access, or delete users |
| roles.view / roles.create / roles.edit / roles.delete | View and manage roles |
| users.access_requests.view / users.access_requests.decide | View broader requests or decide eligible requests |
| notifications.rules.manage / notifications.webhooks.manage | Manage rules or webhook destinations |
| documentation.view / documentation.restricted.view | View ordinary or restricted documentation |
| documentation.create / documentation.edit / documentation.delete | Create, edit, or delete documentation |

Some rows group related slugs for readability. Use the exact slug in the Role editor. Action permissions may automatically imply their corresponding view permission. Effective access is also constrained by project/subscription scope.
## Appendix C. Operational facts to verify on the live server

The source code establishes available commands and declared Laravel schedule entries, but some deployment settings live outside the repository. Confirm these directly on the production server:

1. The Windows Task Scheduler trigger/repeat interval for `scripts/scheduler/sync-all.php`.
2. That the Laravel scheduler is actually invoked.
3. That the queue worker is running for webhook delivery and queued work.
4. Whether and how often `notifications:cleanup` is executed.
5. The current Azure identity, permissions, and tenant/subscription discovery scope.
6. The current live notification destinations and enabled rules.

This guide intentionally describes administrator-facing behaviour rather than internal implementation procedures. Operational deployment details should be maintained by the team responsible for the server.


**Known boundaries and verification notes.**

This guide documents behaviour visible in the reviewed feature/mandatory-mfa source snapshot. It does not claim every deployment has identical data, Azure permissions, scheduled triggers, queue-worker configuration, or enabled notification rules.

Where the UI exposes an action conditionally, the action may be absent for a user without its permission. Where a widget depends on synchronised data, it may be empty until the corresponding job succeeds. Where a recurring server trigger is outside the repository, live server configuration is authoritative.

Do not infer functionality from a database table, model, permission slug, or hidden/temporarily disabled UI element. In particular, Tickets UI is disabled in this source snapshot, and Developer Panel features are not ordinary Super Administrator tools.

---

---

**End of guide.**
