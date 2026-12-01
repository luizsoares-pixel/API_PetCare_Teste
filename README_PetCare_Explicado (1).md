# PetCare API

API REST desenvolvida em PHP puro com PDO e MySQL para gerenciamento de pets e tutores.

Este projeto permite realizar operações de cadastro, consulta, atualização e exclusão de tutores e pets, além de possuir autenticação por token e validação dos dados recebidos.

---

## Tecnologias utilizadas

- PHP 8.1 ou superior
- MySQL 8.0 ou superior / MariaDB
- PDO (PHP Data Objects) para acesso ao banco de dados
- JSON para troca de dados entre cliente e API
- HTTP para comunicação e códigos de status
- XAMPP (ambiente local de desenvolvimento)

## Estrutura do projeto

```text
petcare-api/
├── config/
│   └── database.php
├── controllers/
│   ├── AuthController.php
│   ├── PetController.php
│   └── TutorController.php
├── helpers/
│   ├── auth.php
│   └── response.php
├── banco.sql
├── gerar_hashes.php
├── index.php
├── requisicoes.http
└── README.md
```

---

## Para que serve cada arquivo e pasta?

### `index.php` — Ponto de entrada e roteamento

É o ponto de entrada da API. Recebe as requisições HTTP, identifica o método (GET, POST, PUT ou DELETE) e a rota solicitada, e encaminha a execução para o controlador responsável.

Exemplo: ao solicitar `GET /pets`, o arquivo identifica a rota de pets e direciona a requisição para a lógica correspondente no `PetController`.

**Responsabilidades principais:**
- Identificar o método HTTP e o caminho solicitado.
- Encaminhar cada rota ao controlador adequado.
- Integrar o fluxo de autenticação e execução dos endpoints.

### `config/database.php` — Conexão com o banco de dados

Centraliza a configuração e criação da conexão PHP com o MySQL, utilizando PDO.

**Responsabilidades principais:**
- Configurar host, banco, usuário e senha.
- Criar a conexão PDO que será utilizada pelos controladores.
- Permitir que o PHP execute consultas e operações SQL no banco de dados.

### `controllers/AuthController.php` — Autenticação

Concentra as operações relacionadas à autenticação de usuários.

**Responsabilidades principais:**
- Receber as credenciais de login.
- Verificar se o usuário existe.
- Validar a senha informada.
- Gerenciar o processo de login e a emissão de token.
- Processar a operação de logout.

### `controllers/PetController.php` — Gerenciamento de pets

Implementa as operações e regras relacionadas aos animais cadastrados.

**Responsabilidades principais:**
- Listar pets.
- Consultar um pet por identificador.
- Cadastrar novos pets.
- Atualizar os dados de um pet.
- Excluir pets.
- Aplicar filtros de consulta, como espécie, quando disponíveis.
- Validar os dados enviados e verificar condições de cadastro.

### `controllers/TutorController.php` — Gerenciamento de tutores

Implementa as operações e regras relacionadas aos tutores.

**Responsabilidades principais:**
- Listar tutores.
- Consultar um tutor por identificador.
- Listar os pets de um tutor.
- Cadastrar tutores.
- Atualizar dados de tutores.
- Excluir tutores.
- Validar informações e proteger regras de relacionamento, como impedir a exclusão de tutores que ainda possuem pets cadastrados.

### `helpers/auth.php` — Funções auxiliares de autenticação

Reúne funções de apoio utilizadas na proteção dos endpoints.

**Responsabilidades principais:**
- Obter o token enviado na requisição.
- Verificar a presença e validade do token.
- Auxiliar na identificação do usuário autenticado.
- Impedir o acesso a rotas protegidas quando a autenticação não é válida.

O token normalmente é enviado no cabeçalho HTTP:

```http
Authorization: Bearer SEU_TOKEN
```

### `helpers/response.php` — Padronização de respostas

Centraliza funções auxiliares para retornar respostas da API em JSON e utilizar códigos HTTP apropriados.

Exemplos de códigos HTTP usados pela API:

| Código | Significado |
|---|---|
| `200 OK` | Requisição concluída com sucesso |
| `201 Created` | Recurso criado |
| `401 Unauthorized` | Autenticação ausente ou inválida |
| `404 Not Found` | Recurso não encontrado |
| `409 Conflict` | Conflito com uma regra ou dado existente |
| `422 Unprocessable Entity` | Dados enviados não passaram pela validação |

Exemplo de resposta JSON:

```json
{
  "erro": "Pet não encontrado."
}
```

### `banco.sql` — Estrutura do banco de dados

Arquivo SQL usado para preparar a estrutura do banco de dados e, conforme definido no script, seus dados iniciais.

Pode conter comandos como:
- `CREATE DATABASE` — criar o banco de dados.
- `CREATE TABLE` — criar tabelas.
- `INSERT INTO` — inserir dados.
- `PRIMARY KEY` — identificar registros de forma única.
- `FOREIGN KEY` — estabelecer relacionamentos entre tabelas.

O relacionamento entre tutores e pets permite associar cada animal ao seu responsável por meio de uma chave estrangeira.

### `gerar_hashes.php` — Script auxiliar para hashes de senhas

Script de apoio para gerar hashes de senhas que podem ser utilizados na preparação dos dados iniciais.

No PHP, a função `password_hash()` cria um hash de senha e `password_verify()` permite verificar uma senha digitada em relação ao hash armazenado. Senhas devem ser armazenadas em formato de hash, e não em texto puro.

### `requisicoes.http` — Requisições de teste

Arquivo de apoio para executar testes HTTP durante o desenvolvimento, usando extensões como REST Client no Visual Studio Code.

Permite organizar requisições de autenticação e operações de tutores e pets, incluindo:
- Método HTTP e endpoint.
- Cabeçalhos de autenticação.
- Corpo JSON enviado.
- Casos válidos e inválidos.
- Verificação da resposta e do status HTTP.

Este arquivo é utilizado para testes e não é o responsável pela lógica de funcionamento da API em produção.

### `README.md` — Documentação do projeto

Este documento apresenta o projeto, suas tecnologias, estrutura, responsabilidades de cada arquivo, requisitos e instruções para configuração e execução. Serve como referência para desenvolvedores e para quem deseja entender ou utilizar a API.

---

## Como os arquivos trabalham juntos?

O fluxo geral de uma requisição é:

1. O cliente (por exemplo, o VS Code REST Client) envia uma requisição HTTP.
2. O `index.php` recebe a requisição e identifica a rota e o método.
3. Quando a rota exige autenticação, as funções de `helpers/auth.php` verificam o token.
4. O controlador correspondente (`AuthController`, `PetController` ou `TutorController`) executa as regras da operação.
5. O controlador utiliza a conexão fornecida por `config/database.php` para consultar ou modificar os dados no MySQL.
6. A resposta é formatada e enviada ao cliente em JSON, com o código HTTP apropriado, usando as funções de resposta.

### Exemplo: cadastro de um pet

Em uma requisição `POST /pets`, o cliente envia os dados do animal em JSON. O roteamento direciona a requisição ao `PetController`, a autenticação é verificada se necessária, os dados são validados e o controlador usa PDO para inserir o registro no banco. Em seguida, a API retorna uma resposta com o resultado da operação.

---

## Requisitos

- PHP 8.1+ com a extensão `pdo_mysql` habilitada.
- MySQL 8.0+ ou MariaDB.
- Servidor Apache e PHP configurados (por exemplo, via XAMPP).

## Como executar localmente

1. Inicie o Apache e o MySQL pelo XAMPP.
2. Coloque a pasta do projeto no diretório `htdocs` do XAMPP.
3. Importe o arquivo `banco.sql` no MySQL/phpMyAdmin.
4. Confira as credenciais de banco em `config/database.php`. Se necessário, ajuste usuário e senha de acordo com seu ambiente local.
5. Caso o script de hashes seja necessário para os dados iniciais, execute-o no terminal, dentro da pasta do projeto:

   ```bash
   php gerar_hashes.php
   ```

6. Acesse a API pelo endereço local configurado. No ambiente usado para os testes, a URL base é:

   ```text
   http://localhost/petcare-api/index.php
   ```

7. Utilize `requisicoes.http` para executar os testes e consultar os endpoints.

> As credenciais, tokens e configurações locais devem ser mantidos fora de repositórios públicos quando contiverem informações sensíveis.

---

## Testes

Os testes manuais realizados com o arquivo `requisicoes.http` cobriram:

- Login com credenciais válidas e inválidas.
- Acesso a endpoints sem token e com token inválido.
- Listagem e consulta de tutores e pets.
- Consulta de pets por tutor e filtros por espécie.
- Cadastro, atualização e exclusão de tutores e pets.
- Validação de campos obrigatórios e dados inválidos.
- Verificação de conflitos, duplicidade e regras de relacionamento.
- Logout.

Durante os testes, foi identificada uma diferença no código HTTP retornado pelo cadastro de pet (a operação cadastrou o recurso, mas retornou `200 OK` em vez do esperado `201 Created`) e uma validação de espécie que merece revisão.

---

## Objetivo do projeto

O PetCare API tem como objetivo praticar o desenvolvimento de APIs REST utilizando PHP, organização de código por responsabilidades, integração com banco de dados relacional, autenticação, validação de dados, comunicação HTTP e testes de endpoints.
