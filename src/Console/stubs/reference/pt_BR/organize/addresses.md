---
description: Entenda como a URL é formada e como alterá-la sem quebrar os links.
order: 2
icon: signpost
---

# URLs das páginas

A URL de uma página é o caminho do arquivo dentro da pasta do manual, sem o `.md`:

```
index.md                        /manual
notas/index.md                  /manual/notas
notas/1.emitir-uma-nota.md      /manual/notas/emitir-uma-nota
```

Na maior parte do tempo, você nem precisa pensar nisso. Esta página é para as exceções.

## Encurtar a URL

Às vezes, um nome de arquivo claro gera uma URL longa demais. Com `slug`, você altera só a última parte da URL, sem renomear o arquivo:

```md
---
slug: nova
---

# Emitir uma nota
```

Se o arquivo estiver em `notas/`, a página passa a abrir em `/manual/notas/nova`.

## Mover um arquivo sem mudar a URL

Imagine que muita gente já tem `/manual/ajuda/notas` nos favoritos e você quer reorganizar os arquivos. Mova o arquivo para onde quiser e informe a URL antiga em `url`:

```md
---
url: ajuda/notas
---

# Notas fiscais
```

A URL continua a mesma, e a posição no menu passa a seguir a pasta nova. O campo `url` substitui o caminho todo, sempre dentro do manual.

Já os links escritos com o caminho do arquivo, como `[notas](@/notas)`, precisam ser atualizados. O `manual:build` mostra quais são.

## Mudar a URL sem perder os links antigos

Quando a URL precisa mudar, informe a antiga em `redirect_from`. Quem acessar por ela será levado à página:

```md
---
redirect_from: ajuda/notas
---

# Notas fiscais
```

Se você renomeou uma pasta, faça isso uma vez só, no `index.md` dela: os links antigos para as páginas de dentro também continuam funcionando. Em um manual com [vários idiomas](languages.md), renomeie a pasta ou a página em todos eles. O `redirect_from` em um só já basta.

Se a página já mudou mais de uma vez, use uma lista: `[ajuda/notas, notas-antigas]`. O `/manual` do início é opcional. Se outra página usar uma delas, é essa página que abre, e o `manual:build` avisa.

## Duas páginas com a mesma URL

Isso acontece, por exemplo, com `notas/1.emitir.md` e `notas/2.emitir.md`. O primeiro em ordem alfabética fica com a URL, o outro sai do manual, e o `manual:build` falha e informa quais são os arquivos. Para resolver, renomeie um deles ou defina um `slug`.

## URLs reservadas

O manual usa algumas URLs internamente: `_media/…` para as imagens e os vídeos, `_files/…` para os arquivos, `_manual/assets/…` para os estilos e scripts e `_manual/search.json` para a busca. Nenhuma página pode usá-las. Em manuais com vários idiomas, o parâmetro `?manual_language=` também é reservado.

Para trocar o `/manual`, que vale para todas as páginas, veja [URL do manual](../connect/location.md#url-do-manual).
