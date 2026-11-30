# Projeto de CI/CD com GitLab e Kubernetes

## Visão geral

Este projeto tem como objetivo desenvolver uma estrutura de integração e entrega contínua (CI/CD), utilizando **GitLab CI/CD, Docker e Kubernetes**.

A aplicação utilizada como base foi disponibilizada por [Denilson Bonatti](https://github.com/denilsonbonatti/k8s-projeto1-app-base) e adaptada para trabalhar com componentes independentes, imagens Docker e recursos de orquestração Kubernetes.

O projeto utiliza uma aplicação web composta por frontend, backend e banco de dados MySQL.

## Objetivos

- Organizar a aplicação em componentes independentes.
- Criar imagens Docker para o frontend e backend.
- Configurar os recursos necessários para execução no Kubernetes.
- Estruturar um pipeline de CI/CD utilizando GitLab.
- Automatizar a publicação de imagens no Container Registry.
- Automatizar a implantação dos componentes no Kubernetes.
- Documentar a arquitetura e as configurações necessárias.

## Tecnologias utilizadas

| Tecnologia | Finalidade |
|---|---|
| GitHub | Repositório oficial do código-fonte |
| GitLab CI/CD | Automação do pipeline |
| Docker | Conteinerização da aplicação |
| GitLab Container Registry | Armazenamento das imagens Docker |
| Kubernetes | Orquestração dos componentes |
| PHP 8.4 | Backend da aplicação |
| Apache | Servidor HTTP do backend |
| Nginx | Servidor web e proxy reverso |
| MySQL 8.4 | Banco de dados |
| YAML | Configuração dos recursos Kubernetes |

## Arquitetura

A aplicação está dividida em três componentes principais:

### Frontend

Responsável pela interface da aplicação, desenvolvido com HTML, CSS e JavaScript.

É servido pelo Nginx, que também atua como proxy reverso, encaminhando as requisições destinadas à API para o backend.

### Backend

Desenvolvido em PHP 8.4 e executado pelo Apache.

Responsável por receber os dados enviados pelo formulário, realizar as validações necessárias e registrar as informações no banco de dados.

A comunicação com o MySQL utiliza variáveis de ambiente para definir os parâmetros de conexão.

### Banco de dados

Utiliza MySQL 8.4 para armazenar as mensagens enviadas pela aplicação.

O armazenamento persistente é configurado por meio de um PersistentVolumeClaim (PVC), enquanto a criação inicial da tabela é realizada pelo script `database/init.sql`.

### Fluxo de comunicação

```text
Usuário
   |
   v
Frontend (Nginx)
   |
   | Requisições HTTP /api/
   v
Backend (PHP + Apache)
   |
   | Conexão TCP 3306
   v
MySQL
   |
   v
PersistentVolumeClaim
```

## Estrutura do repositório

```text
k8s-projeto-deploy/
│
├── .dockerignore
├── .gitignore
├── .gitlab-ci.yml
├── README.md
│
├── app/
│   ├── backend/
│   │   ├── conexao.php
│   │   └── index.php
│   │
│   └── frontend/
│       ├── css.css
│       ├── index.html
│       └── js.js
│
├── database/
│   └── init.sql
│
├── docker/
│   ├── backend.Dockerfile
│   ├── frontend.Dockerfile
│   └── nginx.conf
│
└── kubernetes/
    ├── namespace.yaml
    ├── mysql-secret.yaml
    ├── mysql-pvc.yaml
    ├── mysql-deployment.yaml
    ├── mysql-service.yaml
    ├── backend-deployment.yaml
    ├── backend-service.yaml
    ├── frontend-deployment.yaml
    └── frontend-service.yaml
```

## Docker

O projeto possui dois Dockerfiles, um para cada componente da aplicação.

### Backend

Arquivo: `docker/backend.Dockerfile`

Utiliza a imagem `php:8.4-apache`, instalando as extensões `mysqli` e `mbstring`, necessárias para a comunicação com o MySQL e validação de dados.

### Frontend

Arquivo: `docker/frontend.Dockerfile`

Utiliza a imagem `nginx:1.28-alpine`, copiando os arquivos estáticos e a configuração personalizada do Nginx.

### Construção das imagens

Os comandos devem ser executados na raiz do repositório:

```bash
docker build -f docker/backend.Dockerfile -t backend:latest .
docker build -f docker/frontend.Dockerfile -t frontend:latest .
```

O contexto de construção é a raiz do projeto, permitindo que os Dockerfiles acessem os diretórios `app/` e `docker/`.

## Kubernetes

Os manifests estão organizados no diretório `kubernetes/`.

| Recurso | Finalidade |
|---|---|
| Namespace | Isolamento dos recursos do projeto |
| MySQL Secret | Armazenamento das credenciais do banco |
| MySQL PVC | Persistência dos dados do MySQL |
| MySQL Deployment | Gerenciamento do banco de dados |
| MySQL Service | Comunicação interna com o MySQL |
| Backend Deployment | Gerenciamento das réplicas do backend |
| Backend Service | Comunicação interna com o backend |
| Frontend Deployment | Gerenciamento das réplicas do frontend |
| Frontend Service | Exposição do frontend por meio de LoadBalancer |

### Namespace

Todos os recursos são organizados no namespace `k8s-projeto`.

### Banco de dados

O MySQL utiliza um Deployment com uma réplica e estratégia `Recreate`, além de um PVC de 5 GiB para persistência.

O script `database/init.sql` é disponibilizado ao container por meio de um ConfigMap e executado durante a inicialização de um diretório de dados vazio.

**Importante:** os scripts de inicialização da imagem oficial do MySQL são executados somente na primeira inicialização de um diretório de dados vazio. Alterações posteriores no `init.sql` não modificam automaticamente um banco já inicializado.

### Backend

O backend utiliza um Service do tipo `ClusterIP`, permitindo a comunicação interna com o frontend por meio do endereço:

```text
http://backend:80
```

As configurações de conexão com o banco são fornecidas por variáveis de ambiente.

### Frontend

O frontend possui duas réplicas e é exposto por um Service do tipo `LoadBalancer`.

O provisionamento do endereço externo depende do suporte do provedor de Kubernetes a esse tipo de serviço.

### Armazenamento

O PVC solicita 5 GiB de armazenamento persistente. O cluster precisa possuir uma StorageClass padrão ou compatível para provisionar o volume.

## Pipeline CI/CD

O pipeline está definido no arquivo `.gitlab-ci.yml` e é dividido em três etapas:

### 1. Validate

Verifica a existência dos arquivos necessários para o projeto, garantindo que a estrutura esperada esteja presente antes da construção das imagens.

### 2. Build

Possui dois jobs independentes:

- `build:backend`: constrói e publica a imagem do backend.
- `build:frontend`: constrói e publica a imagem do frontend.

As imagens são publicadas no GitLab Container Registry, utilizando o identificador curto do commit como tag.

Exemplo de nomenclatura:

```text
<CI_REGISTRY_IMAGE>/backend:<CI_COMMIT_SHORT_SHA>
<CI_REGISTRY_IMAGE>/frontend:<CI_COMMIT_SHORT_SHA>
```

A construção utiliza Docker-in-Docker (DinD).

### 3. Deploy

O job `deploy:kubernetes` realiza a implantação dos recursos no cluster Kubernetes.

As principais operações são:

1. Criação do namespace.
2. Criação ou atualização do Secret do MySQL.
3. Criação ou atualização do Secret de autenticação do Container Registry.
4. Criação ou atualização do ConfigMap com o script SQL.
5. Solicitação do armazenamento persistente.
6. Aplicação dos Services e Deployments.
7. Acompanhamento da inicialização dos componentes.
8. Verificação dos Pods e Services.

O deploy está configurado para ocorrer somente na branch padrão do projeto.

## Configuração do ambiente GitLab

Para utilizar o pipeline, o código-fonte precisa estar disponível em um projeto GitLab, além do repositório oficial mantido no GitHub.

O GitLab será responsável por executar o CI/CD, enquanto o GitLab Container Registry armazenará as imagens utilizadas pelo Kubernetes.

### Pré-requisitos

- Projeto disponível no GitLab.
- Container Registry habilitado.
- GitLab Runner com executor Docker.
- Runner configurado para permitir execução privilegiada (necessária para Docker-in-Docker).
- Runner configurado para compartilhar o volume `/certs/client`, necessário para o TLS do Docker-in-Docker.
- Cluster Kubernetes acessível pelo Runner.
- `kubectl` e `envsubst` instalados automaticamente pelo job de deploy por meio do comando `apk add --no-cache kubectl gettext`.
- StorageClass compatível com o PVC.
- Provedor Kubernetes com suporte a LoadBalancer, caso seja necessário disponibilizar o frontend externamente.

### Variáveis CI/CD

As variáveis devem ser cadastradas em:

**GitLab → Settings → CI/CD → Variables**

| Variável | Descrição |
|---|---|
| `MYSQL_ROOT_PASSWORD` | Senha do usuário root do MySQL |
| `MYSQL_USER` | Usuário da aplicação no MySQL |
| `MYSQL_PASSWORD` | Senha do usuário da aplicação |
| `K8S_REGISTRY_USER` | Usuário com permissão de leitura no GitLab Container Registry |
| `K8S_REGISTRY_PASSWORD` | Senha ou token de acesso ao Container Registry |
| `KUBECONFIG` | Arquivo de configuração para acesso ao cluster Kubernetes |

### Recomendações para as variáveis

- Configurar as credenciais como variáveis protegidas (*Protected*).
- Habilitar *Masked* para os valores de senha e tokens, quando compatível com as regras do GitLab.
- Utilizar um Deploy Token com permissão `read_registry` para o acesso do Kubernetes às imagens privadas.
- Configurar `KUBECONFIG` como variável do tipo **File**, contendo o arquivo de configuração de acesso ao cluster.
- Garantir que a identidade configurada no KUBECONFIG possua permissões para criar e atualizar o namespace `k8s-projeto` e os recursos utilizados pelo pipeline. A criação do namespace exige permissões de escopo do cluster.

As variáveis automáticas do GitLab, como `CI_REGISTRY`, `CI_REGISTRY_IMAGE`, `CI_REGISTRY_USER` e `CI_REGISTRY_PASSWORD`, são utilizadas durante a construção e publicação das imagens.

## Execução do pipeline

Após disponibilizar o código no GitLab, habilitar o Container Registry, configurar o Runner e cadastrar as variáveis necessárias, o pipeline poderá ser iniciado por meio de um novo commit ou push.

O fluxo de execução será:

```text
Commit / Push
     |
     v
   Validate
     |
     v
    Build
     |
     +------ Backend
     |
     +------ Frontend
     |
     v
    Deploy
     |
     v
  Kubernetes
```

Os jobs de build podem ser executados nas branches do projeto. A implantação no Kubernetes é restrita à branch padrão.

## Observações

- As imagens Docker são identificadas pelo hash curto do commit, permitindo associar cada versão publicada ao código-fonte correspondente.
- As credenciais não devem ser armazenadas diretamente nos arquivos versionados.
- O acesso ao cluster Kubernetes depende das permissões concedidas ao usuário configurado no `KUBECONFIG`.
- O armazenamento persistente depende da infraestrutura disponibilizada pelo cluster.
- O Service `LoadBalancer` depende do provedor Kubernetes para disponibilizar um endereço externo.
- O GitHub permanece como repositório oficial do código-fonte. O GitLab é utilizado para disponibilizar a execução do pipeline e o armazenamento das imagens.

## Autor e referência

Aplicação original: [Denilson Bonatti - k8s-projeto1-app-base](https://github.com/denilsonbonatti/k8s-projeto1-app-base)

Repositório do projeto: [NJSP2004 - k8s-projeto-deploy](https://github.com/NJSP2004/k8s-projeto-deploy)