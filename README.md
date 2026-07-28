# SGCE — Sistema de Gestão de Credenciais de Estágio

Aplicação web para a **gestão de pedidos e emissão de credenciais de estágio** na
Universidade Pedagógica de Maputo (UP-Maputo). Os estudantes submetem pedidos
online; o coordenador analisa-os e emite credenciais oficiais em PDF, com o papel
timbrado da instituição.

> Projecto desenvolvido em **PHP orientado a objetos**, sobre uma arquitectura
> própria inspirada no padrão MVC.

---

## Funcionalidades

- **Registo restrito** a emails institucionais (`@up.ac.mz`)
- Autenticação com **sessões**, **tokens** (proteção CSRF) e opção **"lembrar-me"**
- Dois perfis de acesso: **estudante** e **coordenador**, com permissões distintas
- **Completude de perfil** obrigatória antes de submeter pedidos
- Submissão, edição e acompanhamento de **pedidos de credencial** (estudante)
- Análise, aprovação e **rejeição fundamentada** de pedidos (coordenador)
- **Emissão de credenciais em PDF** com papel timbrado institucional (FPDF)
- **Relatórios em PDF** com estatísticas por curso, estado e tipo de estágio
- Preferência de **tema** (claro/escuro)

---

## Destaques técnicos

- **PHP orientado a objetos** — classes com responsabilidades bem definidas
  (`DB`, `User`, `Pedido`, `Session`, `Token`, `Hash`, `Validate`, `Input`...).
- **Autoload** de classes via `spl_autoload_register`.
- **Acesso a dados com `mysqli` e _prepared statements_**, protegendo contra
  injeção de SQL.
- **Palavras-passe com _hashing_** (classe `Hash`) — nunca em texto simples.
- **Tokens anti-CSRF** nos formulários (classe `Token`).
- **Sistema de permissões por grupo**, com regras guardadas em JSON.
- **Credenciais de base de dados externas** ao código (fora do repositório).
- **Geração de PDF** (credenciais e relatórios) com a biblioteca FPDF.

---

## Arquitectura

```
htdocs/
├── index.php          # Página inicial
├── login.php          # Autenticação
├── register.php       # Registo de estudantes
├── logout.php
├── core/
│   ├── init.php               # Arranque, config e autoload
│   └── config.local.php       # Credenciais locais (NÃO versionado)
├── Classes/           # Classes do sistema (DB, User, Pedido, Session...)
├── functions/         # Funções auxiliares (sanitização)
├── Views/             # Interface por perfil (auth, estudante, coordenador)
├── lib/fpdf/          # Biblioteca de geração de PDF
└── img/               # Recursos gráficos
```

---

## Tecnologias

- **PHP** (orientado a objetos)
- **MySQL** com **mysqli** — acesso a dados
- **FPDF** — geração de documentos PDF
- **HTML, CSS e JavaScript** — interface

---

## Como executar

**Requisitos:** PHP 7.4+ e MySQL (ou um ambiente como XAMPP).

1. Clonar o repositório:

   ```bash
   git clone https://github.com/<o-teu-utilizador>/sgce.git
   cd sgce
   ```

2. Criar a base de dados e as tabelas a partir do esquema fornecido:

   ```bash
   mysql -u root -p < schema.sql
   ```

3. Configurar as credenciais locais da base de dados:

   ```bash
   cp core/config.local.example.php core/config.local.php
   ```

   Depois editar `core/config.local.php` com o utilizador e palavra-passe do teu
   MySQL.

4. Iniciar o servidor a partir da raiz do projecto:

   ```bash
   php -S localhost:8000
   ```

5. Abrir o navegador em `http://localhost:8000`.

> **Nota sobre perfis:** o registo cria contas de **estudante** (grupo 1). Para
> obteres um **coordenador** (grupo 2), altera o `groupId` do utilizador para `2`
> na base de dados.

> **Segurança:** o ficheiro `core/config.local.php` está no `.gitignore` e nunca
> é enviado para o repositório — as credenciais ficam apenas na tua máquina.

---

## Capturas de tela

### Autenticação

![Ecrã de login](screenshots/login.png)

### Painel principal

![Dashboard](screenshots/dashboard.png)

### Lista de Pedidos

![Lista de Pedidos](screenshots/lista.png)

### Credencial gerada

![Credencial de estágio](screenshots/credencial.png)

## Autor

Agostinho Jr. Matsule
