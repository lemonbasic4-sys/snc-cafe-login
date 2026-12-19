### Batch Import
```
cd C:\xampp\htdocs\snc-cafe-login

C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root -e "source database_ni_jus10\01-schema.sql"
C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root -e "source database_ni_jus10\02-user_accounts.sql"
C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root -e "source database_ni_jus10\03-product_seeds.sql"
```