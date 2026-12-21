# 餐廳訂位系統 SDD 教學範例

本資料夾是 Spec-Driven Development 教學範例的全部規格文件。先讀文件，再寫程式。

## 什麼是 SDD

SDD 是 Spec-Driven Development，中文常譯為規格驅動開發。做法是先把需求寫成可以檢查的規格，再依規格寫程式，程式與規格不一致時，以規格為準，或先修改規格再改程式。

規格不只是給人讀的說明文字，而是能被工具直接使用的產物：契約可以產生 Mock Server，驗收情境可以變成自動化測試，Lint 與契約測試可以在 CI 擋下偏離規格的修改。

### 與常見做法的差異

| 面向 | 先寫程式再補文件 | SDD |
| :--- | :--- | :--- |
| 起點 | 工程師對需求的理解 | 經過確認的 PRD 與 API 契約 |
| 文件 | 事後補寫，容易過期 | 事前撰寫，並由測試持續驗證 |
| 前後端協作 | 後端完成後前端才能對接 | 契約完成後，前端用 Mock 先行 |
| 需求變更 | 直接改程式，文件未必同步 | 先改規格，再改測試與程式 |
| 驗收 | 靠人工操作確認 | 驗收情境對應自動化測試 |

### 四個步驟

```mermaid
graph LR
    S1[1. 設計契約<br/>OpenAPI 與 Lint] --> S2[2. Mock<br/>Prism]
    S2 --> S3[3. 平行開發<br/>先寫測試再實作]
    S3 --> S4[4. 契約測試<br/>偵測規格漂移]
    S4 -.規格需更新.-> S1
```

| 步驟 | 目的 | 本專案的對應 |
| :--- | :--- | :--- |
| 1. 設計契約 | 把需求轉成機器可讀的 API 契約，並用 Spectral 檢查品質 | [PRD.md](PRD.md)、[api/openapi.yaml](api/openapi.yaml) |
| 2. Mock | 契約一完成就能回應請求，前端不必等後端 | Prism Mock Server |
| 3. 平行開發 | 依驗收情境先寫失敗的測試，再實作讓測試通過 | [acceptance/reservation.md](acceptance/reservation.md)、[test-data.md](test-data.md) |
| 4. 契約測試 | 確認實際回應符合契約，抓出規格漂移 | Spectator，流程見 [workflow.md](workflow.md) |

規格漂移指程式的實際行為與規格宣告不一致，例如後端悄悄改了欄位名稱。第 4 步就是為了讓這種落差在 CI 階段被發現，而不是上線後由使用者發現。

### 適用與不適用

- 適合：有多個使用者共用的 API、前後端分工、需求會反覆變動、需要稽核或追溯的系統。
- 不太需要：一次性腳本、只有一位開發者且沒有外部使用者的小工具。這時可以只保留契約與測試，省略 Mock 與 SDK 生成。

### 常見誤解

- SDD 不是寫越多文件越好，每份文件都要有人使用，或有工具檢查。
- 規格不是一次定案，變更時依 [workflow.md](workflow.md) 的順序更新，並由 [traceability.md](traceability.md) 確認沒有遺漏。
- 規格先行不代表不能發現規格錯誤。實作時發現的矛盾，要回頭修規格，不要只改程式。

### SDD 與資安

SDD 無法取代滲透測試與程式碼審查，但能把一部分安全問題變成可檢查的規格，擋住「沒寫、沒測、被悄悄改掉」這幾類問題。

| 階段 | 做法 | 本專案的對應 |
| :--- | :--- | :--- |
| 需求 | 把安全需求寫成可驗收的規則，不留給工程師臨場判斷 | [PRD.md](PRD.md) 第 5 節的隱私與安全條文 |
| 契約 | 在契約內宣告認證方式、欄位長度限制與統一的錯誤格式 | [api/openapi.yaml](api/openapi.yaml) 的 `maxLength` 與 Problem Details |
| 驗收情境 | 把攻擊者的做法寫成負向測試 | [acceptance/reservation.md](acceptance/reservation.md) 第八節 SEC 系列，以及 LK-02、BD-17 |
| Lint | 用 Spectral 自訂規則強制安全慣例 | [api/governance.md](api/governance.md) 第 5 節 |
| 契約測試 | 回應多出契約沒有的欄位時測試失敗，抓出資料洩漏 | Spectator，見 [workflow.md](workflow.md) |
| 追溯矩陣 | 找出有規則卻沒有情境守著的項目 | [traceability.md](traceability.md) |

SDD 做不到的事：

- 規格沒寫的風險，測試不會守，例如 SQL 注入與授權繞過。
- 並行搶桌位在 SQLite 上只能做循序驗證，真正的鎖要用 MySQL 或 PostgreSQL 驗。
- 依賴套件的漏洞、設定錯誤與部署面的問題，不在規格範圍內。
- 規格本身有漏洞時，實作越忠實越危險，所以規格需要有人審查。

目前尚未決定的安全項目，包含速率限制數值、冪等鍵、電話遮蔽規則、個資保存期限與員工角色對應，都列在 [architecture.md](architecture.md) 的待確認事項。

想實際走一遍，請見 [teaching-guide.md](teaching-guide.md)。

## 文件地圖

| 文件 | 角色 | 讀者 |
| :--- | :--- | :--- |
| [PRD.md](PRD.md) | 需求規格書，業務規則與範圍 | PM、QA、工程師 |
| [architecture.md](architecture.md) | 系統架構，資料表與設計決策 | 工程師 |
| [architecture/database-schema.md](architecture/database-schema.md) | 資料庫 Schema，資料表與實體關聯圖 | 工程師 |
| [api/openapi.yaml](api/openapi.yaml) | API 契約，單一真實來源 | 前後端工程師 |
| [acceptance/reservation.md](acceptance/reservation.md) | 驗收規格，情境、操作、驗證 | PM、QA、工程師 |
| [traceability.md](traceability.md) | 需求追溯矩陣，規則、契約、情境對照 | PM、QA、工程師 |
| [test-data.md](test-data.md) | 測試資料與固定時間規格 | QA、工程師 |
| [ui/staff-backend.md](ui/staff-backend.md) | 員工後台畫面規格 | 工程師、設計 |
| [api/governance.md](api/governance.md) | API 版本政策、錯誤目錄、Spectral 規則規劃 | 前後端工程師 |
| [workflow.md](workflow.md) | 開發流程、指令、完成定義 | 工程師 |
| [teaching-guide.md](teaching-guide.md) | 教學導引，逐步走完 SDD 流程 | 講師、學員 |

## 文件之間的關係

```mermaid
graph LR
    PRD[PRD 需求] --> ARCH[architecture 架構]
    PRD --> ACC[驗收規格]
    PRD --> API[OpenAPI 契約]
    ARCH --> API
    API --> MOCK[Prism Mock]
    API --> TEST[契約測試]
    ACC --> TEST
    TEST --> IMPL[Laravel 實作]
    ACC --> TRACE[追溯矩陣]
    PRD --> TRACE
    API --> TRACE
    DATA[測試資料] --> TEST
    ARCH --> UI[後台畫面規格]
    UI --> IMPL
```

## 修改規則

- 業務規則只寫在 PRD，技術設計只寫在 architecture，API 欄位只寫在 OpenAPI，其他文件用連結引用。
- 規則有變動時，依序更新 PRD、OpenAPI、驗收規格與追溯矩陣，最後才改程式，完整流程與完成定義見 [workflow.md](workflow.md)。
