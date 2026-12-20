# SDD 教學導引

以本專案走完 Spec-Driven Development 的四個步驟。建議一堂課約 3 小時，每一步驟都以「先產出文件，再驗證」為節奏。

## 學習目標

- 說明為何契約要先於實作
- 能把業務規則轉成 OpenAPI 與驗收情境
- 能用 Mock Server 讓前端先行，並用契約測試防止規格漂移

## 課程流程

| 階段 | 時間 | 活動 | 產出 |
| :--- | :--- | :--- | :--- |
| 0 | 20 分鐘 | 閱讀 [PRD.md](PRD.md) 與 [traceability.md](traceability.md)，找出沒有驗收情境的規則 | 問題清單 |
| 1 | 40 分鐘 | 對照 [api/openapi.yaml](api/openapi.yaml)，執行 Spectral 檢查 | Lint 通過的契約 |
| 2 | 30 分鐘 | 啟動 Prism Mock Server，用 curl 驗證回應 | 可對接的 Mock |
| 3 | 40 分鐘 | 依 [驗收規格](acceptance/reservation.md) 與 [test-data.md](test-data.md) 先寫 Pest 測試，全數失敗 | 紅燈的測試集 |
| 4 | 40 分鐘 | 實作 Action 與 Controller，讓測試轉綠 | 綠燈的實作 |
| 5 | 20 分鐘 | 以 Spectator 契約測試，故意改一個欄位名稱，觀察規格漂移被抓到，流程見 [workflow.md](workflow.md) | 漂移報告 |

## 指令備忘

```bash
npx @stoplight/spectral-cli lint docs/api/openapi.yaml
npx @stoplight/prism-cli mock docs/api/openapi.yaml -p 4010
curl "http://localhost:4010/api/v1/restaurants/sunrise-bistro/availability?date=2026-12-18&party_size=2"
php artisan test --compact
```

## 討論題

1. 為什麼 [PRD.md](PRD.md) 把「最小適配選桌」寫成明確規則，而不是留給工程師決定？
2. RS-04 並行搶桌位的驗收情境，要怎麼在測試中穩定重現？
3. LK-02 為何回應 404 而不是 403？對安全性有什麼影響？
4. 若要新增候補名單，應該先改哪一份文件？

## 補充閱讀

- 契約版本與破壞性變更的判斷見 [api/governance.md](api/governance.md)。
- 後台畫面的規格見 [ui/staff-backend.md](ui/staff-backend.md)。

## 練習作業

1. 新增需求：顧客可修改訂位時間。依序更新 PRD、OpenAPI 與驗收規格，並說明這是否為破壞性變更。
2. 為 AV-04 補上人數 5 的對照情境。
3. 在 OpenAPI 故意移除一個必填欄位，觀察 Lint 與契約測試分別在哪一關失敗。
