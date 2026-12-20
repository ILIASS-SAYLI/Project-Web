<?php
/*
 * Gabarit commun des documents PDF (bibliothèque FPDF 1.9) :
 * logo de l'école, titre et date d'édition sur chaque document.
 */
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

class ClubPDF extends FPDF
{
    public string $titre;

    public function __construct(string $titre, string $orientation = 'P')
    {
        parent::__construct($orientation, 'mm', 'A4');
        $this->titre = $titre;
        $this->SetTitle(self::t($titre), false);
        $this->SetAuthor(self::t(ECOLE));
        $this->SetMargins(18, 18, 18);
        $this->SetAutoPageBreak(true, 22);
        $this->AliasNbPages();
        $this->AddPage();
    }

    /** FPDF utilise l'encodage Windows-1252 avec les polices standard. */
    public static function t(?string $s): string
    {
        $s = str_replace(['’', '«', '»', '—', '–'], ["'", '"', '"', '-', '-'], (string) $s);
        $out = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        return $out === false ? mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8') : $out;
    }

    public function Header(): void
    {
        $this->Image(__DIR__ . '/../../frontend/assets/img/logo.png', 18, 14, 48, 0);
        $this->SetXY(72, 13);
        $this->SetFont('Helvetica', 'B', 13);
        $this->SetTextColor(139, 30, 45);
        $this->Cell(0, 6, self::t(ECOLE), 0, 2);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(100, 110, 125);
        $this->Cell(0, 5, self::t('Gestion des clubs étudiants'), 0, 2);
        $this->Cell(0, 5, self::t('Édité le ' . date('d/m/Y à H:i')), 0, 2);
        $this->SetDrawColor(224, 138, 30);
        $this->SetLineWidth(0.8);
        $this->Line(18, 36, $this->GetPageWidth() - 18, 36);
        $this->SetY(42);
        $this->SetFont('Helvetica', 'B', 17);
        $this->SetTextColor(139, 30, 45);
        $this->Cell(0, 10, self::t($this->titre), 0, 1, 'C');
        $this->Ln(3);
        $this->SetTextColor(30, 36, 51);
    }

    public function Footer(): void
    {
        $this->SetY(-15);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(120, 128, 140);
        $this->Cell(0, 8, self::t(ECOLE . ' · Page ' . $this->PageNo() . ' / {nb}'), 0, 0, 'C');
    }

    /** Ligne « libellé : valeur ». */
    public function infoLine(string $label, string $value): void
    {
        $this->SetFont('Helvetica', 'B', 11);
        $this->Cell(45, 8, self::t($label), 0, 0);
        $this->SetFont('Helvetica', '', 11);
        $this->MultiCell(0, 8, self::t($value));
    }

    /** Tableau simple : $widths en mm, $aligns 'L'|'C'|'R'. */
    public function table(array $headers, array $rows, array $widths, array $aligns = [], float $h = 8): void
    {
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetFillColor(139, 30, 45);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(200, 206, 216);
        $this->SetLineWidth(0.2);
        foreach ($headers as $i => $head) {
            $this->Cell($widths[$i], 9, self::t($head), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(30, 36, 51);
        $fill = false;
        foreach ($rows as $row) {
            if ($this->GetY() + $h > $this->GetPageHeight() - 22) {
                $this->AddPage();
            }
            $this->SetFillColor(244, 246, 250);
            foreach ($row as $i => $cell) {
                // Texte trop long : on réduit la police (jusqu'à 6 pt) pour qu'il tienne dans la cellule
                $txt = self::t((string) $cell);
                $size = 9;
                while ($size > 6 && $this->GetStringWidth($txt) > $widths[$i] - 2) {
                    $this->SetFontSize(--$size);
                }
                while (strlen($txt) > 3 && $this->GetStringWidth($txt) > $widths[$i] - 2) {
                    $txt = rtrim(substr($txt, 0, -4)) . '...';
                }
                $this->Cell($widths[$i], $h, $txt, 1, 0, $aligns[$i] ?? 'L', $fill);
                $this->SetFontSize(9);
            }
            $this->Ln();
            $fill = !$fill;
        }
    }

    public function send(string $filename): void
    {
        $this->Output('I', $filename);
        exit;
    }
}
