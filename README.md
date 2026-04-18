# Cadeias de Markov de Tempo Discreto — Previsão de Ações da BOVESPA

Ferramenta web desenvolvida durante projeto de iniciação científica financiado pela **FAPESB** (UESC), com o objetivo de prever tendências de preços de ações da BOVESPA utilizando **Cadeias de Markov de Tempo Discreto (CMTD)**.

---

## Sumário

- [Pré-requisitos](#pré-requisitos)
- [Como executar com Docker](#como-executar-com-docker)
- [Como executar sem Docker](#como-executar-sem-docker)
- [Importando dados](#importando-dados)
- [Features](#features)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Variáveis de ambiente](#variáveis-de-ambiente)
- [Solução de problemas](#solução-de-problemas)

---

## Pré-requisitos

### Com Docker (recomendado)
- [Docker](https://www.docker.com/) 20+
- [Docker Compose](https://docs.docker.com/compose/) v2+

### Sem Docker
- PHP 7.4 com extensões: `mongodb`, `zip`, `mbstring`, `curl`
- [Composer](https://getcomposer.org/)
- [MongoDB](https://www.mongodb.com/) 4.x

---

## Como executar com Docker

### 1. Clone o repositório

```bash
git clone <url-do-repositorio>
cd CadeiasMarkovDiscretas
```

### 2. Verifique o arquivo `.env`

O arquivo `.env` já está configurado para uso com Docker:

```env
MONGO_HOST=mongo
MONGO_PORT=27017
```

### 3. Suba os containers

```bash
docker compose up -d --build
```

Esse comando irá:
- Construir a imagem PHP 7.4 + Apache
- Executar `composer install` automaticamente dentro do container
- Subir o MongoDB 4.4 com volume persistente
- Criar o diretório `assets/COTAHIST/ZIP/` com permissões corretas

### 4. Acesse a aplicação

```
http://localhost:8000
```

> **Importante:** Na primeira execução o banco estará vazio. Siga o passo de [Importação de dados](#importando-dados) antes de usar as previsões.

### Comandos úteis

```bash
# Ver logs em tempo real
docker compose logs -f php

# Parar os containers
docker compose down

# Parar e remover dados do MongoDB
docker compose down -v

# Acessar o shell do container PHP
docker compose exec php bash

# Acessar o MongoDB
docker compose exec mongo mongo stock
```

---

## Como executar sem Docker

### 1. Instale as dependências

```bash
composer install
```

### 2. Configure o banco

Crie um arquivo `.env` na raiz do projeto:

```env
MONGO_HOST=localhost
MONGO_PORT=27017
```

### 3. Configure permissões

```bash
chmod -R 777 runtime/ web/assets/ assets/
```

### 4. Configure o servidor web

Aponte o document root para a pasta `web/`. Exemplo de VirtualHost Apache:

```apache
<VirtualHost *:80>
    DocumentRoot /caminho/para/CadeiasMarkovDiscretas/web
    <Directory /caminho/para/CadeiasMarkovDiscretas/web>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Ative o `mod_rewrite`:

```bash
a2enmod rewrite && service apache2 restart
```

---

## Importando dados

Os dados históricos são obtidos diretamente do portal da **B3** (COTAHIST) e precisam ser importados antes de usar qualquer funcionalidade de previsão.

### Via interface web (recomendado)

1. Acesse `http://localhost:8000/import`
2. Selecione o tipo **Anual**
3. Informe o ano desejado (ex: `2020`)
4. Clique em **Iniciar Importação**
5. Aguarde — o progresso é exibido em tempo real na tela

> O processo faz o download automático do arquivo ZIP da B3, extrai e persiste os registros filtrados no MongoDB. Pode levar alguns minutos dependendo da conexão e do tamanho do arquivo.

### Via endpoint HTTP

```
GET http://localhost:8000/import-data?startDate=2020&type=year
```

| Parâmetro   | Tipo   | Exemplo      | Descrição                    |
|-------------|--------|--------------|------------------------------|
| `startDate` | string | `2020`       | Ano (para `type=year`)       |
| `type`      | string | `year`/`day` | Granularidade da importação  |

Retorno JSON:
```json
{
  "status": "success",
  "count": 127234,
  "message": "127.234 registros importados com sucesso."
}
```

### Recomendação de dados

Para usar previsões com janela de treinamento de 12 meses, importe ao menos 2 anos consecutivos:

```
http://localhost:8000/import-data?startDate=2019&type=year
http://localhost:8000/import-data?startDate=2020&type=year
```

Os dados da B3 estão disponíveis a partir de 2000. As ações monitoradas incluem aproximadamente 260 ativos, entre eles: `PETR3`, `PETR4`, `VALE3`, `BBDC3`, `BBDC4`, `ITUB3`, `ITUB4`, `BBAS3`, `WEGE3`, `ABCB4` e outros.

---

## Features

### Importação de Dados — `/import`
- Download automático do arquivo COTAHIST direto da B3
- Suporte a importação anual e diária
- Barra de progresso animada com fases descritivas durante o processamento
- Retorno JSON com contagem exata de registros salvos
- Histórico de importações exibido na sessão


## Variáveis de ambiente

| Variável     | Padrão      | Descrição                 |
|--------------|-------------|---------------------------|
| `MONGO_HOST` | `localhost` | Host do servidor MongoDB  |
| `MONGO_PORT` | `27017`     | Porta do servidor MongoDB |

Com Docker, o `.env` configura `MONGO_HOST=mongo` (nome do serviço interno do Compose).

---

## Solução de problemas

### `vendor/autoload.php` não encontrado
```bash
docker compose exec php composer install --no-interaction
```

### Erro de permissão em `runtime/` ou `assets/`
```bash
docker compose exec php chmod -R 777 /app/runtime /app/web/assets /app/assets
```

### Previsões redirecionam para home sem resultado
O banco está vazio ou o período de treinamento não tem dados. Importe os dados primeiro:
```
http://localhost:8000/import
```

### Período de treinamento sem dados
Ocorre quando a janela de treinamento (N meses antes do `início`) não possui dados importados.

**Exemplo:** `início = 01/06/2020` com `período = 12 meses` requer dados de junho/2019 a maio/2020.

Solução: importe o ano anterior ou reduza o período de treinamento.

### Porta 8000 já em uso
Altere a porta no `docker-compose.yml`:
```yaml
ports:
  - '8080:80'
```


