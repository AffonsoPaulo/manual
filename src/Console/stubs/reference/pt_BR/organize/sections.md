---
title: Menu e seções
description: Agrupe as páginas em pastas e escolha a ordem em que aparecem.
order: 1
key: organize.sections
---

# Menu e seções

O menu do manual é a sua pasta de arquivos. Não existe uma lista de páginas para manter: ao criar, mover ou apagar um arquivo, o menu muda junto.

## Criar uma seção

Crie uma pasta e coloque páginas dentro dela:

```
docs/manual
├── index.md
├── notas/
│   ├── cancelar-uma-nota.md
│   └── emitir-uma-nota.md
└── clientes/
    └── cadastrar-um-cliente.md
```

O menu agora tem as seções "Clientes" e "Notas", que abrem e fecham. O nome vem da pasta: `contas-a-pagar` aparece como "Contas A Pagar". A próxima parte mostra como escrever outro.

Uma seção pode ter outras dentro. Crie `clientes/documentos/`, e "Documentos" aparece dentro de "Clientes".

## Dar uma página à seção

Sem mais nada, selecionar uma seção só abre a lista no menu. Para que ela tenha uma página, crie um arquivo `index.md` na pasta. Você pode escrever só um título:

```md
# Notas fiscais
```

A página lista tudo o que há na seção, com as descrições, e se atualiza sozinha. O título também passa a ser o nome da seção no menu. É assim que você escreve "Contas a pagar", ou um nome com acentos.

Se preferir uma introdução sua, escreva o texto depois do título. A página então mostra o seu texto em vez da lista.

O `index.md` da raiz é a página inicial do manual. Se ele não existir, o manual abre na primeira página do menu.

## Escolher a ordem

Por padrão, a ordem é alfabética, com "Passo 2" antes de "Passo 10". Para escolher a sua, comece os nomes com um número e um ponto:

```
docs/manual
├── index.md
├── 1.notas/
│   ├── index.md
│   ├── 1.emitir-uma-nota.md
│   └── 2.cancelar-uma-nota.md
└── 2.clientes/
    └── cadastrar-um-cliente.md
```

"Notas" agora vem antes de "Clientes". Os números não aparecem no menu nem no endereço: `1.emitir-uma-nota.md` continua em `/manual/notas/emitir-uma-nota`. Você pode renumerar quando quiser, porque [os links também os ignoram](../write/links.md#levar-a-outra-página).

Se não quiser renomear os arquivos, defina `order` no topo da página. Para uma seção, defina no `index.md` dela:

```md
---
order: 1
---

# Notas fiscais
```

`order` vale mais que o número do nome. As páginas com posição vêm primeiro, e as outras seguem em ordem alfabética.

> [!NOTE]
> O número pode ter quantos dígitos você quiser. Sem o ponto, ele faz parte do nome, por isso `2024-relatorio.md` e `404-erro.md` ficam como estão.

## Escolher a cor de uma seção

Defina `color` no `index.md` da seção. Os nomes `violet`, `teal`, `pink`, `orange`, `green` e `slate` já vêm prontos, e você pode criar os seus:

```php
'section_colors' => true,
'theme' => [
    'colors' => ['financeiro' => ['#0f766e', '#2dd4bf']],
],
```

## Guiar a leitura

No pé de cada página, os links *Anterior* e *Próxima* seguem a ordem do menu e passam de uma seção para a outra. Quem está aprendendo pode ler o manual do começo ao fim, então pense na ordem como a de um curso. As páginas [escondidas](../write/page-settings.md#esconder-uma-página) são puladas.

## Escolher bons nomes

Algumas ideias que costumam funcionar:

- Dê às seções o nome do que as pessoas querem fazer, como "Notas" e "Clientes", e não o dos módulos do código.
- Trate de uma tarefa por página, com o título que alguém buscaria: "Cancelar uma nota", e não "Módulo de cancelamento".
- Escreva uma [`description`](../write/page-settings.md#resumir-a-página) em todas as páginas. É ela que torna úteis as listas das seções.
