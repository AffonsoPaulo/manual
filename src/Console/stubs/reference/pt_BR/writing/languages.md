---
title: Vários idiomas
description: Ofereça as mesmas páginas em mais de um idioma e deixe os leitores escolherem.
order: 6
key: writing.languages
---

# Vários idiomas

Cada idioma tem a sua pasta, e os leitores veem o que preferem no mesmo endereço:

```
docs/manual
├── _images/                  imagens de todos os idiomas
├── pt_BR/
│   └── primeiros-passos.md   /manual/primeiros-passos
└── es/
    └── primeiros-passos.md   /manual/primeiros-passos
```

Se você só quer os botões e as mensagens em outro idioma, e não as páginas, veja [Textos da interface](../customizing/texts.md).

## Incluir um idioma

Estes passos incluem o espanhol em um manual escrito em português:

1. [Publique a configuração](../reference/configuration.md) e liste os idiomas. Quem usa um idioma fora da lista vê o primeiro.

   ```php
   'languages' => ['pt_BR', 'es'],
   ```

2. Mova as páginas que você já tem para `docs/manual/pt_BR`. Deixe `_images` onde está. As páginas fora das pastas dos idiomas são ignoradas.

3. Copie as páginas para `docs/manual/es` e traduza o texto. **Mantenha os nomes dos arquivos**: são eles que ligam uma página à sua tradução. Mantenha também a `key`, se houver.

4. [Traduza a interface](../customizing/texts.md#incluir-um-idioma). Português do Brasil e inglês já estão prontos.

5. Veja o que falta:

   ```bash
   php artisan manual:build
   ```

   ```
   Not translated to "es": pt_BR/clientes/cadastrar-um-cliente.md
   ```

Em um manual novo, defina `languages` antes do `manual:init`, e as primeiras páginas são criadas em cada idioma. Depois disso, `manual:make "Primeiros passos" --language=es` escolhe o idioma da página.

## Nomes dos idiomas

Os idiomas e as pastas seguem a ISO 15897, como no Laravel: `es` só para o idioma, `pt_BR` ou `en_GB` quando o país importa. A configuração também entende `pt-br`, mas a pasta precisa ser `pt_BR`. `manual:build` avisa sobre outras grafias.

## Qual idioma os leitores veem

1. O que escolheram no menu do manual.
2. O da aplicação: `APP_LOCALE`, ou o que `App::setLocale()` define para o visitante. `MANUAL_LOCALE` substitui, se estiver definido. Uma variante também conta, então `es_MX` vê `es`.
3. O primeiro da lista.

### O menu de idiomas

Aparece ao lado do botão de tema quando há dois ou mais idiomas. A escolha fica em um cookie, `manual_language`, e vale só para o manual. Ao trocar de idioma, o leitor continua na mesma página, ou vai para a página inicial quando ela não está traduzida.

Cada idioma aparece com o próprio nome, como *Español*, quando o PHP tem a extensão `intl`. O país só aparece para diferenciar variantes: *Português (Brasil)* e *Português (Portugal)*. Sem `intl`, os idiomas que não são português ou inglês aparecem pelo código. Você também pode escrever os nomes:

```php
'languages' => ['pt_BR' => 'Português', 'es' => 'Español (Latinoamérica)'],
```

### Se a aplicação já tem um menu de idiomas

Desligue o do manual, que passa a seguir só a aplicação e ignora as escolhas anteriores:

```php
'language_switcher' => false,
```

Se a aplicação define o idioma em um middleware próprio, inclua-o em [`middleware`](../customizing/integration.md#restringir-o-acesso).

## Páginas sem tradução

Você pode publicar antes de traduzir tudo. Uma página sem tradução abre em um idioma que a tem, com o menu e a busca também nesse idioma.

Os links funcionam do mesmo jeito. Um link para uma página não traduzida, também com `doc()` ou `doc_public()`, abre a página em um idioma que a tem. Quando a tradução fica pronta, o mesmo link abre a tradução.

`manual:build` lista o que falta traduzir e não falha por causa disso.

## Imagens

`_images` é compartilhada por todos os idiomas. Para traduzir uma captura de tela, coloque um arquivo com o mesmo nome na pasta do idioma, como `es/_images/login.png`. As outras imagens continuam vindo da pasta compartilhada.
