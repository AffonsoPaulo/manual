---
description: Exemplos prontos para copiar. Apague esta página quando não precisar mais dela.
icon: pen-line
---

# Como escrever páginas

Cada arquivo `.md` é uma página, e cada pasta é uma seção do menu. Para criar uma página:

```bash
php artisan manual:make "guia/Emitir uma nota"
```

## Configurações da página

O bloco no início do arquivo é opcional:

```md
---
description: Uma frase que aparece no topo da página, nos cartões e na busca.
order: 2
---

# Emitir uma nota
```

O título vem da linha que começa com `#`. A posição no menu vem do `order` ou de um número no nome do arquivo, como em `2.emitir-uma-nota.md`. Sem nenhum dos dois, vale a ordem alfabética.

## Links e imagens

Escreva o caminho do arquivo, e o manual cuida da URL:

```md
[Página inicial](../index.md)
[Avisos](como-escrever.md#avisos)
```

Salve as imagens na pasta `_images`. O texto entre aspas é a legenda:

```md
![Tela de login](@image/login.png "Tela de login")
```

## Avisos

```md
[!WARNING]
Esta ação não pode ser desfeita.
[/WARNING]
```

[!WARNING]
Esta ação não pode ser desfeita.
[/WARNING]

Também existem `NOTE`, `TIP`, `IMPORTANT` e `CAUTION`.

## Tabelas e tarefas

```md
| Campo    | Obrigatório |
| -------- | :---------: |
| Nome     |     sim     |
| Telefone |     não     |

- [x] Tarefa concluída
- [ ] Tarefa pendente
```

| Campo    | Obrigatório |
| -------- | :---------: |
| Nome     |     sim     |
| Telefone |     não     |

- [x] Tarefa concluída
- [ ] Tarefa pendente

## Código em abas

Coloque blocos de código um logo depois do outro e dê um nome a cada um com `tab`:

````md
```bash tab="npm"
npm install
```

```bash tab="pnpm"
pnpm install
```
````

```bash tab="npm"
npm install
```

```bash tab="pnpm"
pnpm install
```

## Quer ver mais?

Também há blocos para respostas que abrem e fecham, abas, vídeos, cartões e página inicial. Todos estão explicados na documentação do pacote, que também é um manual. Para lê-la, rode este comando em um projeto de teste, para que ela não se misture às suas páginas:

```bash
php artisan manual:init --reference
```
