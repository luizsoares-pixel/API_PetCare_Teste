# PetCare API

API REST desenvolvida em PHP puro com PDO e MySQL para gerenciamento de pets e tutores.

## Requisitos
- PHP 8.1+ com extensao `pdo_mysql` habilitada
- MySQL 8.0+ ou MariaDB

## Como rodar o projeto

1. **Importe o banco de dados:**
   Execute o arquivo `banco (1).sql` no seu servidor MySQL.

2. **Configure a conexao (se necessario):**
   Edite `config/database.php` caso seu usuario ou senha do MySQL sejam diferentes de `root` e senha vazia.

3. **Gere os hashes das senhas iniciais:**
   No terminal, dentro da pasta do projeto, execute:
   ```bash
   php gerar_hashes.php

4. **Login para testes**

   "email_usuario": "professor@petcare.com",

   "senha": "123456"
