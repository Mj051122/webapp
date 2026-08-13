Windows/XAMPP note
==================

Laravel must be able to write to `storage/` and `bootstrap/cache/`.
On Windows with XAMPP, give those folders full write permissions for the Apache/PHP process user to avoid compiled Blade view cache errors such as `rename(...storage/framework/views/*.tmp, ...storage/framework/views/*.php): Access is denied`.
