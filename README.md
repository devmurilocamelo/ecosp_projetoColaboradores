# EcoSP Core API — Módulo C

API REST em PHP + MySQL para categorias de resíduos, ecopontos, agendamentos de descarte, fotos e histórico de EcoPoints.

## Requisitos

- PHP 8.1+ com as extensões `pdo_mysql`, `mbstring` e `fileinfo` (padrão no XAMPP)
- MySQL 8+ ou MariaDB 10.4+
- Apache com `mod_rewrite` e `AllowOverride All` (padrão no XAMPP)

## Instalação

1. Copie o projeto para a pasta pública do Apache com o nome exigido, por exemplo `C:\xampp\htdocs\XXX_modulo_c`.
2. Importe o banco: no phpMyAdmin, importe `database/schema_inicial.sql`, ou pelo terminal:
   ```bash
   mysql -u root -p --default-character-set=utf8mb4 < database/schema_inicial.sql
   ```
3. Opcional, para simular a banca: importe também `database/seed_teste_avaliador.sql`.
4. A conexão usa `localhost`, `root`, senha vazia e o banco `ecosp_db`, o padrão do XAMPP. Para mudar, defina as variáveis de ambiente da seção [Deploy no Render](#deploy-no-render-docker) ou altere os valores padrão em `config/conexao.php`.
5. A pasta `uploads/` precisa ter permissão de escrita para o Apache.
6. Teste: `GET http://localhost/XXX_modulo_c/api/` deve responder `{"name":"EcoSP Core API","status":"online"}`.

Na prova, a URL base é `http://IP_DO_SERVIDOR/XXX_modulo_c/api/`. O roteador detecta a pasta sozinho; não é preciso alterar código.

## Deploy no Render (Docker)

O `Dockerfile` sobe a API com PHP 8.3 + Apache, escutando na porta da variável `PORT` que o Render define.

### 1. Banco MySQL

O Render não oferece MySQL gerenciado, então o banco fica fora dele. Opções:

- **TiDB Cloud Starter** (gratuito, compatível com MySQL): usa porta `4000` e exige SSL com certificado público; basta `DB_SSL=true`.
- **Aiven for MySQL** (plano gratuito): exige SSL com o certificado da própria Aiven. Baixe o `ca.pem`, adicione no Render como *Secret File* com o nome `ca.pem` e defina `DB_SSL_CA=/etc/secrets/ca.pem`.
- **MySQL como Private Service no próprio Render**: plano pago com disco persistente. Na mesma rede interna não precisa de SSL (`DB_SSL=false`).

Depois de criar o banco, importe `database/schema_inicial.sql` nele (por MySQL Workbench, DBeaver ou pelo terminal). O script cria o banco `ecosp_db`.

```bash
mysql -h HOST -P PORTA -u USUARIO -p --ssl-mode=REQUIRED --default-character-set=utf8mb4 < database/schema_inicial.sql
```

### 2. Web Service

1. No Render, crie um **New > Web Service**, escolha este repositório e o branch `main`.
2. Em **Language**, selecione **Docker**. Em **Instance Type**, selecione **Free**.
3. Em **Environment Variables**, cadastre:

| Variável | Exemplo | Padrão |
|---|---|---|
| `DB_HOST` | `gateway01.us-east-1.prod.aws.tidbcloud.com` | `localhost` |
| `DB_PORT` | `4000` | `3306` |
| `DB_NAME` | `ecosp_db` | `ecosp_db` |
| `DB_USER` | `xxxxxxxx.root` | `root` |
| `DB_PASS` | senha do banco | vazio |
| `DB_SSL` | `true` | `false` |
| `DB_SSL_CA` | `/etc/secrets/ca.pem` | certificados do sistema |
| `DB_SSL_VERIFY` | `true` | `true` |

4. Clique em **Create Web Service**. Quando o deploy terminar, teste `https://NOME-DO-SERVICO.onrender.com/api/`.

Também dá para criar tudo por **New > Blueprint**: o Render lê o `render.yaml` e pede os valores das variáveis.

### 3. No front-end

A URL base passa a ser `https://NOME-DO-SERVICO.onrender.com/api`, e as fotos ficam em `https://NOME-DO-SERVICO.onrender.com/` + `photo_path`.

### Limitações do plano gratuito

- O serviço hiberna após 15 minutos sem acesso; a primeira requisição depois disso pode levar cerca de um minuto.
- O disco do container é apagado a cada deploy ou reinício, então as fotos enviadas se perdem. Para mantê-las, adicione um *Persistent Disk* (plano pago) montado em `/var/www/html/uploads`.
- Se a conexão falhar, a API responde `{"error":"Não foi possível conectar ao banco de dados."}` e o motivo aparece na aba **Logs** do Render, na linha `[EcoSP API] Falha na conexão`.

### Testar a imagem localmente

```bash
docker build -t ecosp-api .
docker run --rm -p 8080:80 -e DB_HOST=host.docker.internal -e DB_USER=root ecosp-api
```

A API fica em `http://localhost:8080/api/`.

## Estrutura

```text
api/
  index.php              ponto de entrada único: CORS, erros, rotas
  .htaccess              envia toda URL de api/ para o index.php
config/
  conexao.php            conexão PDO ($conn)
database/
  schema_inicial.sql     criação do banco ecosp_db e dados iniciais
  seed_teste_avaliador.sql
src/
  Core/                  Router, Request, Response, HttpException, autoload
  Controllers/           Category, Ecopoint, Schedule, History
  Models/                Category, Ecopoint, Schedule (todas as queries)
  Services/              ScheduleService (regras), PhotoUploadService
  Validators/            ScheduleValidator
uploads/
  .htaccess              bloqueia execução de scripts na pasta
docker/
  apache.conf            VirtualHost usado no container
  php.ini                limites de upload e fuso horário
Dockerfile               imagem PHP 8.3 + Apache para o Render
render.yaml              Blueprint do Render
```

Toda classe em `src/` usa `namespace App\<Pasta>` e o arquivo tem o mesmo nome da classe.

## Integração com o front-end

- Todas as respostas são JSON em UTF-8 (`Content-Type: application/json; charset=utf-8`).
- CORS liberado para qualquer origem (`GET`, `POST`, `OPTIONS`); o front pode rodar em outra porta, como Vite ou Live Server.
- Números chegam como número (`points_per_kg`, `weight_kg`, `latitude`...), não como texto.
- Datas no formato `AAAA-MM-DD`.
- `POST /api/schedules` aceita JSON (`Content-Type: application/json`) ou formulário.
- A foto fica acessível em `URL_DO_PROJETO/` + `photo_path`, por exemplo `http://localhost/XXX_modulo_c/uploads/foto_residuo.png`.

### Formato dos erros

```json
{ "error": "Dados inválidos.", "details": { "weight_kg": "Deve ser maior que zero." } }
```

`details` aparece só no 422 e traz uma mensagem por campo, pronta para exibir ao lado do input.

| Status | Quando |
| --- | --- |
| 200 | Sucesso |
| 201 | Agendamento criado |
| 400 | JSON malformado ou falha no envio do arquivo |
| 404 | Rota, protocolo ou histórico não encontrado |
| 405 | Método errado na rota (header `Allow` indica o certo) |
| 413 | Foto maior que 5 MB |
| 422 | Validação: campo faltando, formato inválido, regra de negócio |
| 500 | Erro interno (detalhe só no log do servidor) |

## Rotas

### GET /api/categories

Lista as categorias e a pontuação por quilo.

```json
[
  { "id": 1, "name": "Plásticos e Garrafas PET", "slug": "plasticos", "description": "Polímeros, recipientes e garrafas limpas e secas.", "points_per_kg": 15, "icon_name": "plastic" }
]
```

### GET /api/ecopoints

Filtros opcionais: `category_id` (ecopontos que aceitam a categoria) e `neighborhood` (busca parcial, sem diferenciar maiúsculas). Podem ser combinados. Sem resultado, responde `[]`.

```http
GET /api/ecopoints?category_id=5&neighborhood=Pinheiros
```

```json
[
  {
    "id": 1, "name": "Ecoponto Pinheiros - Marginal", "address": "Praça Victor Civita, 100",
    "neighborhood": "Pinheiros", "latitude": -23.561414, "longitude": -46.697582,
    "operating_hours": "08:00 - 18:00", "contact_phone": "(11) 3031-1001",
    "accepted_categories": [ { "id": 5, "name": "Eletrônicos e Baterias", "slug": "eletronicos", "description": "...", "points_per_kg": 50, "icon_name": "cpu" } ]
  }
]
```

### POST /api/schedules

```json
{
  "citizen_name": "Ana Souza",
  "citizen_email": "ana@email.com",
  "ecopoint_id": 3,
  "category_id": 5,
  "weight_kg": 2.35,
  "scheduled_date": "2026-12-10"
}
```

Regras:

- Todos os campos são obrigatórios.
- O e-mail precisa ter formato válido; ele é salvo em minúsculas.
- `weight_kg` deve ser maior que zero; aceita `2.35` ou `"2,35"`.
- `scheduled_date` não pode ser anterior a hoje (horário de Brasília).
- O ecoponto precisa aceitar a categoria.
- Pontos = `round(weight_kg * points_per_kg)`.
- O protocolo é único, no formato `ECO-2026-XXXXX`, e o status inicial é `Pendente`.

Resposta `201`:

```json
{
  "id": 4, "protocol": "ECO-2026-48213", "citizen_name": "Ana Souza", "citizen_email": "ana@email.com",
  "ecopoint_id": 3, "ecopoint_name": "Ecoponto Santana - Cruzeiro", "category_id": 5,
  "category_name": "Eletrônicos e Baterias", "weight_kg": 2.35, "ecopoints_earned": 118,
  "scheduled_date": "2026-12-10", "status": "Pendente", "photo_path": null, "created_at": "2026-12-01 08:30:00"
}
```

### POST /api/schedules/upload-photo

`multipart/form-data` com os campos `protocol` e `photo`.

```js
const form = new FormData();
form.append('protocol', 'ECO-2026-48213');
form.append('photo', input.files[0]);
await fetch(`${API}/schedules/upload-photo`, { method: 'POST', body: form });
```

- Aceita JPG, PNG ou WEBP de até 5 MB; o tipo real do arquivo é verificado, não só a extensão.
- Arquivo vazio, corrompido ou incompleto (envio interrompido) → `422` com a mensagem em `details.photo`.
- O nome original é preservado em `uploads/`. Se já existir um arquivo com o mesmo nome, recebe sufixo (`foto-2.png`).
- Um novo envio para o mesmo protocolo substitui a foto anterior.
- Protocolo inexistente → `404`.
- Resposta `200`: o agendamento atualizado, no mesmo formato do `POST /api/schedules`, com `photo_path` preenchido.

### GET /api/schedules/citizen/{email}

```json
{
  "citizen_email": "carlos@email.com",
  "citizen_name": "Carlos Silva",
  "total_ecopoints": 160,
  "total_weight_recycled_kg": 6.0,
  "schedules_count": 2,
  "history": [
    { "protocol": "ECO-2026-10002", "ecopoint_id": 1, "ecopoint_name": "Ecoponto Pinheiros - Marginal", "category_id": 5, "category_name": "Eletrônicos e Baterias", "weight_kg": 2.0, "ecopoints_earned": 100, "scheduled_date": "2026-10-18", "status": "Concluido", "photo_path": null }
  ]
}
```

- Histórico do mais recente para o mais antigo.
- Agendamentos `Cancelado` aparecem no histórico, mas não entram em `total_ecopoints` nem em `total_weight_recycled_kg`.
- Sem histórico → `404`; e-mail inválido → `422`.

## Exemplo de uso no front

```js
const API = 'http://localhost/XXX_modulo_c/api';

async function api(path, options = {}) {
  const res = await fetch(`${API}${path}`, options);
  const data = await res.json();
  if (!res.ok) throw { status: res.status, ...data };
  return data;
}

const categorias = await api('/categories');

try {
  const agendamento = await api('/schedules', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(formulario),
  });
} catch (erro) {
  if (erro.status === 422) mostrarErrosNosCampos(erro.details);
}
```
