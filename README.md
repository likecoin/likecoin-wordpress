# Web3Press WordPress Plugin By LikeCoin

[![WordPress plugin downloads](https://img.shields.io/wordpress/plugin/dt/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![WordPress plugin rating](https://img.shields.io/wordpress/plugin/r/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![WordPress plugin version](https://img.shields.io/wordpress/plugin/v/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![WordPress version tested](https://img.shields.io/wordpress/v/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![CI](https://github.com/likecoin/likecoin-wordpress/actions/workflows/ci.yml/badge.svg)](https://github.com/likecoin/likecoin-wordpress/actions/workflows/ci.yml)

## About

Web3Press 5.0 connects WordPress to [3ook.com](https://3ook.com), the decentralized bookstore that replaced Liker Land:

- **3ook.com Book block** and `[3ook_book url="..."]` shortcode: a book card built from the store page's Open Graph tags, cached for a day, with author overrides.
- **Referral links:** book links carry `?from=@handle`, using the post author's 3ook.com handle or the site's.
- **Share panel** in the post editor: the post as a Threads thread, an Instagram caption and plain text for Facebook, cut between sentences and never rewritten.
- **Publish to Internet Archive** for every public post type, with the result shown in post lists.
- **Web Monetization** with the `<link rel="monetization">` wallet address tag.

The LikeCoin button, ISCN badge and Writing NFT blocks were removed in 5.0 because the like.co services behind them are retired. Existing Writing NFT blocks render nothing.

## Development Setup

The suggested way of development environment is docker based. This guide will
assume you have Docker Community Edition 18+ installed. Please download at
[https://store.docker.com](https://store.docker.com) and follow the
installation instruction.

``` bash
# Build the docker images, run it for the first time or you have dependency updates
docker-compose build

# Run the dev env
docker-compose up

# Install nodejs dependencies
# npm install
```

## JavaScript Development
Requires Node.js 22 or newer.
``` bash
npm ci

# Rebuild the admin settings page in watch mode
npm run dev:admin:settings

# Build everything before committing; the built files in likecoin/assets are committed
npm run build

# Lint JS and CSS
npm run lint

# Unit tests
npm test
```

## PHP Development
``` bash
composer install

# Check the WordPress coding standard and PHP 7.4+ compatibility
composer run lint
```
