---
title: Manual
description: Transforme uma pasta de arquivos Markdown em um site de documentação dentro da sua aplicação Laravel.
layout: home
---

[!HERO]
# A documentação do seu sistema, dentro dele

Transforme uma pasta de arquivos Markdown em um site de documentação dentro da sua aplicação Laravel.

[!BUTTON] [Instalar](create/installation.md)
[!BUTTON outline] [Seguir o tutorial](create/first-manual.md)

[!ASIDE]
```bash tab="Instalar"
composer require affonsopaulo/manual
php artisan manual:init
```

```bash tab="Criar página"
php artisan manual:make "Primeiros passos"
```

```bash tab="Verificar"
php artisan manual:build
```
[/ASIDE]
[/HERO]

[!CONTINUE]

## O que você quer fazer?
[!CARDS from=sections]

## Como funciona

Com este pacote, a documentação fica no mesmo repositório do código. Você escreve arquivos Markdown em uma pasta do projeto e eles viram um site completo, com menu, busca, tema claro e escuro e links entre as páginas.

Por exemplo, crie o arquivo `docs/manual/notas/emitir-uma-nota.md`:

```md
# Emitir uma nota

Acesse **Pedidos**, abra o pedido e clique em **Emitir nota**.
```

Salve e pronto: a página já está em `/manual/notas/emitir-uma-nota`, aparece na seção "Notas" do menu e pode ser encontrada pela busca. Não é preciso registrar rotas, compilar nada nem manter uma lista de páginas.
