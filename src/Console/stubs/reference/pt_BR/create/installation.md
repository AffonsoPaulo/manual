---
title: Instalação
description: Inclua o pacote em uma aplicação Laravel e abra a primeira página.
order: 1
key: create.installation
---

# Instalação

## Antes de começar

Você precisa de uma aplicação com Laravel **12** ou **13** e PHP **8.3** ou mais recente. O PHP precisa das extensões `dom`, `fileinfo`, `libxml` e `mbstring`, que quase todas as instalações já têm.

Se você pretende escrever o manual em [mais de um idioma](../organize/languages.md), vale ter também a extensão `intl`. Com ela, o menu mostra o nome de cada idioma, como *Español*. Ela é opcional.

## Instalar o pacote

Na pasta da aplicação, instale o pacote com o Composer:

```bash
composer require affonsopaulo/manual
```

Depois, crie as primeiras páginas:

```bash
php artisan manual:init
```

O comando mostra os arquivos que criou e, no fim, o endereço do manual:

```
created guia/como-escrever.md
created guia/index.md
created index.md
Manual scaffold complete: 3 created, 0 overwritten, 0 skipped.
Edit the files in /app/docs/manual
See them at http://localhost/manual
```

Abra o endereço. O manual já está funcionando, com uma página inicial e uma seção de exemplo. As páginas vêm no idioma da aplicação, definido em `APP_LOCALE`, em português do Brasil ou em inglês.

## O que foi criado

Tudo fica em `docs/manual`, uma pasta comum da aplicação, que você inclui no Git com o resto do código:

```
docs/manual
├── _images/               capturas de tela e outras imagens
├── index.md               a página inicial
└── guia/                  uma seção do menu
    ├── index.md
    └── como-escrever.md   exemplos para copiar
```

Experimente: abra `index.md`, mude uma frase, salve e recarregue a página. É assim que se trabalha com o manual o tempo todo.

> [!IMPORTANT]
> **O manual é público por padrão.** Qualquer pessoa que chegue ao endereço pode ler. Se o conteúdo é só para a sua equipe ou para quem tem conta, [escolha quem pode ler](../connect/access.md) antes de publicar.

## Ter esta documentação no seu computador

As páginas que você está lendo também vêm no pacote. Para tê-las à mão, crie-as em um projeto de teste, e não na aplicação em que você escreve o seu manual, porque elas se misturariam às suas páginas:

```bash
php artisan manual:init --reference
```

## O próximo passo

As páginas de exemplo mostram que tudo funciona, mas ainda não falam do seu sistema. Em [Seu primeiro manual](first-manual.md), você troca o exemplo por conteúdo de verdade.
