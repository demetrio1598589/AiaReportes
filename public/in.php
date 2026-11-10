<?php
// coloca la contraseña que quieras y guarda a la base de datos el hash generado
echo password_hash("123", PASSWORD_DEFAULT);