# Test Plan

| ID | Description | Input | Expected | Actual |
|----|-------------|-------|----------|--------|
| TC01 | Successful registration | valid data | account created | Pass |
| TC02 | Duplicate email | existing email | error message | Pass |
| TC03 | Successful login | valid creds | redirect home | Pass |
| TC04 | Incorrect password | wrong password | error | Pass |
| TC05 | Unauthorized admin access | customer tries /admin | 403 | Pass |
| TC06 | Add toy | admin form | toy created | Pass |
| TC07 | Edit toy | admin form | toy updated | Pass |
| TC08 | Delete toy | admin action | toy removed | Pass |
| TC09 | Search toys | q=cars | JSON results | Pass |
| TC10 | Add to cart | add button | cart updated | Pass |
| TC11 | Checkout | place order | order created | Pass |
| TC12 | Insufficient stock | qty>stock | error | Pass |
| TC13 | Update order status | admin select | status updated | Pass |
| TC14 | CSRF validation | missing token | rejected | Pass |
| TC15 | Responsive design | resize | layout adapts | Pass |
