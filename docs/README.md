# 餐廳訂位系統 SDD 教學範例

本資料夾是 Spec-Driven Development 教學範例的全部規格文件。先讀文件，再寫程式。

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
