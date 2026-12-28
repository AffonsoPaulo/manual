---
title: Comandos
description: Criar páginas, conferir o manual e limpar o cache, com todas as opções.
order: 2
key: options.commands
---

# Comandos

O pacote tem quatro comandos. No dia a dia, você usa dois: `manual:make` para criar páginas e `manual:build` para conferir. As mensagens deles são em inglês.

## Começar um manual

```bash
php artisan manual:init
```

Cria as primeiras páginas, no idioma da aplicação. Se você já definiu vários [`languages`](../organize/languages.md), cria em cada um.

Os arquivos que já existem são mantidos. Para voltar aos originais, use `--force`, que **apaga o que você escreveu neles**:

```bash
php artisan manual:init --force
```

Para criar esta documentação em vez das páginas iniciais, use `--reference`.

## Criar uma página

```bash
php artisan manual:make "notas/Emitir uma nota"
```

O que vem antes da última barra é a pasta, e o resto é o título. O comando cria `notas/emitir-uma-nota.md` com o título já escrito. Se a pasta tem um [número](../organize/sections.md#escolher-a-ordem), como `01-notas`, a página vai para ela, e você não precisa digitá-lo.

Você pode definir os [ajustes da página](../write/page-settings.md) na mesma linha:

```bash
php artisan manual:make "notas/Emitir uma nota" --order=1 --key=notas.emitir --description="Do pedido à nota na caixa de entrada."
```

Todas as opções:

| Opção | O que faz | Exemplo |
|---|---|---|
| `--title=` | Usa um título diferente do nome | `--title="Emitir"` |
| `--description=` | [Resume a página](../write/page-settings.md#resumir-a-página) | `--description="Do pedido à nota."` |
| `--order=` | [Escolhe a posição](../write/page-settings.md#escolher-a-posição-no-menu) | `--order=1` |
| `--slug=` | [Troca o fim do endereço](../organize/addresses.md#encurtar-o-endereço-de-uma-página) | `--slug=nova` |
| `--url=` | [Troca o endereço inteiro](../organize/addresses.md#manter-o-endereço-de-uma-página-que-mudou-de-lugar) | `--url=ajuda/notas` |
| `--key=` | [Dá um nome fixo](../write/page-settings.md#dar-um-nome-fixo-à-página) | `--key=notas.emitir` |
| `--hidden` | [Esconde do menu e da busca](../write/page-settings.md#esconder-uma-página) | `--hidden` |
| `--language=` | Escolhe um dos [`languages`](../organize/languages.md). Sem ela, o da aplicação | `--language=es` |
| `--force` | Substitui a página, se ela já existir | `--force` |

Para que as páginas novas venham com as partes que você sempre usa, [mude o modelo](../style/screens.md#mudar-o-modelo-das-páginas-novas).

## Conferir o manual

```bash
php artisan manual:build
```

Lê todas as páginas, diz o que está errado e deixa tudo pronto para as visitas. Rode antes de publicar e em cada [deploy](../publish/deploy.md).

Alguns problemas fazem o comando falhar, com um código de saída diferente de zero. São os que deixam uma página fora do manual:

- um valor inválido no [topo do arquivo](../write/page-settings.md#quando-uma-página-tem-um-erro);
- um endereço ou uma `key` que duas páginas usam;
- um `route()`, `doc()` ou `doc_public()` que não encontra nada.

Outros são só avisos, porque a página ainda abre:

- links para arquivos ou partes de páginas que não existem;
- imagens que não existem ou com diferença entre maiúsculas e minúsculas;
- páginas sem tradução e pastas de idiomas com o nome errado, em um manual com vários idiomas.

## Limpar o cache

```bash
php artisan manual:clear
```

Apaga o que o manual guardou, inclusive de versões antigas, e nada mais. Você quase nunca precisa dele, porque as mudanças nos arquivos são notadas sozinhas. Veja [Quando limpar](../publish/cache.md#quando-limpar).
