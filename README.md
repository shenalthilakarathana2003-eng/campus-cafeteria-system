# Campus Cafeteria Meal Planning and Pre-Order System

## XAMPP eke run karana widiha
1. `cafeteria` folder eka `C:\xampp\htdocs\` ekata copy karanna.
2. XAMPP Control Panel eken Apache saha MySQL start karanna.
3. http://localhost/phpmyadmin > Import > `database.sql`.
4. http://localhost/cafeteria/ open karala account ekak register karanna.
5. Oya admin wenna, phpMyAdmin eke SQL tab eke:
   `UPDATE cafeteria.users SET role='admin' WHERE email='oyage@email.com';`
6. Kitchen page eken menu items add karanna. Users page eken manager / kitchen roles denna.

Cutoff time saha pickup slots wenas karanna `config.php` balanna.
