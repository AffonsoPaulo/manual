---
title: Textos, códigos e tabelas
description: Tudo o que você pode usar no texto de uma página, com exemplos para copiar.
order: 1
key: write.markdown
---

# Textos, códigos e tabelas

As páginas são escritas em Markdown, o mesmo formato dos arquivos README do GitHub. Se você já escreveu um, sabe quase tudo desta página. Se não, copie os exemplos e troque o texto.

## O básico

Uma linha em branco separa os parágrafos. O resto são marcas simples em volta do texto:

```md
Selecione **Emitir nota** e confira o *total*. O arquivo se chama `nota.pdf`.

- Um item
- Outro item

1. Primeiro passo
2. Segundo passo
```

O resultado é este:

Selecione **Emitir nota** e confira o *total*. O arquivo se chama `nota.pdf`.

- Um item
- Outro item

1. Primeiro passo
2. Segundo passo

Uma boa convenção é usar negrito para o que aparece na tela, como o nome de um botão, e acentos graves para o que a pessoa digita.

## Dividir a página com títulos

Comece a página com um único `#`, que é o título dela. Use `##` para as partes e `###` para as divisões de uma parte:

```md
# Emitir uma nota

## Antes de começar

## Emitir

### Emitir várias de uma vez
```

Quando a página tem duas partes ou mais, o sumário "Nesta página" aparece ao lado do texto e acompanha a leitura. Ele mostra os títulos de `##` a `####`.

Cada título também tem um endereço próprio. Passe o mouse sobre um deles e selecione o `#` que aparece para abrir esse endereço, que você pode mandar para alguém. Para apontar para um título a partir de outra página, veja [Levar a uma parte da página](links.md#levar-a-uma-parte-da-página).

## Destacar um aviso

Algumas informações não podem se perder no meio do texto. Escreva uma citação, com `>`, e comece com o tipo do aviso:

```md
> [!WARNING]
> Uma nota emitida não pode ser editada.
```

> [!WARNING]
> Uma nota emitida não pode ser editada.

São cinco tipos. Escolha pelo que acontece se a pessoa não ler:

> [!NOTE]
> `[!NOTE]`: uma informação útil. Nada dá errado sem ela.

> [!TIP]
> `[!TIP]`: um jeito melhor ou mais rápido de fazer.

> [!IMPORTANT]
> `[!IMPORTANT]`: sem isto, não funciona.

> [!WARNING]
> `[!WARNING]`: sem isto, a pessoa pode ter um problema.

> [!CAUTION]
> `[!CAUTION]`: sem isto, a pessoa pode perder dados ou causar um estrago.

O tipo é sempre escrito em inglês, e o nome aparece no idioma do manual. Uma citação sem tipo continua sendo uma citação comum.

## Mostrar código

Coloque o código entre duas linhas com três acentos graves e escreva a linguagem na primeira:

````md
```php
Invoice::issue($order);
```
````

```php
Invoice::issue($order);
```

A linguagem define as cores e aparece no topo da caixa, ao lado de um botão para copiar. Para mostrar um texto sem cores, como a saída de um comando, use `text`.

## Comparar em uma tabela

Tabelas servem para comparar itens com as mesmas características. Separe as colunas com `|`:

```md
| Plano  | Preço | Ativo |
| ------ | ----: | :---: |
| Básico |    10 |  sim  |
| Equipe |    40 |  sim  |
```

| Plano  | Preço | Ativo |
| ------ | ----: | :---: |
| Básico |    10 |  sim  |
| Equipe |    40 |  sim  |

Os dois-pontos na segunda linha alinham a coluna: à direita com `----:`, ao centro com `:---:`. Em telas pequenas, uma tabela larga rola para o lado sem levar a página junto.

## Listar tarefas

Para uma lista de conferência, comece os itens com `[ ]` ou `[x]`:

```md
- [x] Cliente cadastrado
- [ ] Nota emitida
```

- [x] Cliente cadastrado
- [ ] Nota emitida

As caixas mostram o que você escreveu. Quem lê não pode marcá-las.

## Usar HTML ou outros recursos

Se você escrever HTML em uma página, ele é removido. Isso é proposital: uma marca `<script>` em um arquivo poderia executar código no navegador de quem lê. Se só pessoas de confiança editam o manual, você pode [permitir o HTML](../options/configuration.md#permitir-html-nas-páginas).

Para recursos que o Markdown não tem, como notas de rodapé, [inclua uma extensão](../options/configuration.md#incluir-recursos-ao-markdown).
