---
title: Endereços das páginas
description: De onde vem o endereço de uma página e como mudá-lo sem quebrar os links.
order: 2
key: organize.addresses
---

# Endereços das páginas

O endereço de uma página é o caminho do arquivo dentro da pasta do manual, sem `.md`:

```
index.md                        /manual
notas/index.md                  /manual/notas
notas/01-emitir-uma-nota.md     /manual/notas/emitir-uma-nota
```

Na maioria das vezes, você não precisa pensar nisso. Esta página é para quando precisar.

## Encurtar o endereço de uma página

Um arquivo com um nome claro para você pode ter um endereço longo. Com `slug`, você troca só a última parte e mantém o nome do arquivo:

```md
---
slug: nova
---

# Emitir uma nota
```

Se o arquivo está em `notas/`, a página agora abre em `/manual/notas/nova`.

`slug` também serve para manter dois dígitos que fazem parte do nome, e não da ordem. O arquivo `10-dicas.md` abre em `/manual/dicas`. Com `slug: 10-dicas`, abre em `/manual/10-dicas`.

## Manter o endereço de uma página que mudou de lugar

Imagine que as pessoas já têm nos favoritos `/manual/ajuda/notas`, e você quer reorganizar os arquivos. Mova o arquivo para onde quiser e escreva nele o endereço antigo, em `url`:

```md
---
url: ajuda/notas
---

# Notas fiscais
```

O endereço continua o mesmo, e a posição no menu passa a seguir a pasta nova. `url` troca o caminho inteiro, sempre dentro do manual.

Os links escritos com o caminho do arquivo, como `[notas](../notas/index.md)`, precisam apontar para o lugar novo. O `manual:build` diz quais são.

## Quando dois arquivos têm o mesmo endereço

Pode acontecer com `notas/01-emitir.md` e `notas/02-emitir.md`, por exemplo. O primeiro em ordem alfabética fica com o endereço, o outro fica fora do manual, e o `manual:build` falha dizendo quais são. Renomeie um deles ou dê a ele um `slug`.

## Endereços reservados

O manual usa alguns endereços para funcionar: `_images/…` para as imagens, `_manual/assets/…` para os estilos e scripts e `_manual/search.json` para a busca. Nenhuma página pode ocupar esses lugares. Em um manual com vários idiomas, o parâmetro `?manual_language=` também é dele.

Para mudar a parte `/manual`, que vale para todas as páginas, veja [Escolher o endereço do manual](../connect/location.md).
