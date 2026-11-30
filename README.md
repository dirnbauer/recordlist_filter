# 🔎 Record list filter

Adds a filter to the TYPO3 record list. Combine rules with AND and OR, nest groups and negate them. The input fits
each field, and relations can be searched like any other field, including how many related items a record has.

A second module, *Query records*, searches a whole table across every page and exports the result as CSV.
The filter always uses the permissions of the backend user who applies it.

![The record list of website users with an active filter](Documentation/Images/RecordListFilterActive.png)

Watch the video (opens YouTube):

[![Video: the record list filter in action](https://img.youtube.com/vi/8dvd4uMijcA/hqdefault.jpg)](https://www.youtube.com/watch?v=8dvd4uMijcA)

## 📦 Installation

```bash
composer require georgringer/recordlist-filter
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
```

Requires TYPO3 14.3 or 15 and PHP 8.3 to 8.6.

## 📚 Documentation

Usage, limits and notes for developers are in [`Documentation/`](Documentation/Index.rst).

## 📄 License

GPL-2.0-or-later. Author: Georg Ringer.
