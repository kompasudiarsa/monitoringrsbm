# Vendored XLS writer dependencies

Unmodified upstream PHP files for output-only Excel generation. License notices retained in source and package manifests. Local include path is restored after each generation. No imports/formulas are processed.

- https://github.com/pear/Spreadsheet_Excel_Writer pinned commit `233fdeb918ee925acff85901eb7cc6da5538f4b9`
- https://github.com/pear/OLE pinned commit `c5a62eebc0a643cbd31c202a7baf551cd35e6110`
- https://github.com/pear/pear-core-minimal pinned commit `c7b55789d01de0ce090d289b73f1bbd6a2f113b1`
- https://github.com/pear/Console_Getopt pinned commit `f0098a82893216f4fa879bef1a962c0b11a6353f`

Requires PHP >=5.6 plus mbstring/iconv for UTF-8 BIFF8 output (application targets PHP >=7.3).
