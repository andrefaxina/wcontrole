<?php
//####################################################################################################################################################
//Class TableFPDF
//####################################################################################################################################################
//Methods:
//SetRowHeight
//SetBorderActive
//SetSupressHeaderLabels
//SetHeaderFontName
//SetHeaderFontType
//SetHeaderFontSize
//SetFontName
//SetFontType
//SetFontSize
//AddColumn
//StartPrinting
//StartRow
//EndRow
//AddValue
//PrintRow
//PrintSubHeader
//PrintSubtotal
//StartSubreport
//EndSubreport
//AddSubreportColumn
//####################################################################################################################################################

class TableFPDF {
    protected $_columns = array();
    protected $_columns_bkp = array();
    protected $_values = array();
    protected $_offset = 0;
    protected $_offset_bkp = 0;
    protected $_border = true;
    protected $_supress_header_labels = false;
    protected $_row_height = 15;
    protected $_start_x;
    protected $_start_y;
    protected $_row_bg;
    protected $_row_x;
    protected $_row_y;
    protected $_row_end_y;
    protected $_row_h;
    protected $_header_font_name = 'Arial';
    protected $_header_font_type = 'B';
    protected $_header_font_size = 10;
    protected $_font_name = 'Arial';
    protected $_font_type = '';
    protected $_font_size = 10;
    protected $_first = true;
    protected $_subreport = false;
    protected $_subreport_columns = array();
    protected $_subreport_offset = 0;
    protected $_print_subheader1 = false;
    protected $_print_subheader2 = false;
    protected $_print_subheader3 = false;

    //*******************************************************************************
    //Protected methods
    //*******************************************************************************
    protected function _showLog( $texto ) {
        $fp = fopen( 'log.txt', 'w' );
        fwrite( $fp, $texto );
        fclose( $fp );
    }

    protected function _ColorfromHex( $hex ) {
        $R = hexdec( substr( $hex, 1, 2 ) );
        $G = hexdec( substr( $hex, 3, 2 ) );
        $B = hexdec( substr( $hex, 5, 2 ) );
        $color = array(
            'r' => $R,
            'g' => $G,
            'b' => $B
        );
        return $color;
    }

    protected function _PrintHeader( $pdf, $new ) {
        $row_end_y = $this->_row_end_y;
        $tpdf = clone $pdf;
        $pagei = $tpdf->PageNo();

        $this->_PrintHeaderValues( $tpdf, $new );
        $pagef = $tpdf->PageNo();
        unset( $tpdf );
        if ( $pagei != $pagef ) {
            $pdf->AddPage();
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = 0;

        } else {
            $this->_row_end_y = $row_end_y;

        }
        if ( $this->_border ) $pdf->Line( $this->_row_x, $this->_row_end_y, ( $this->_row_x + $this->_offset ), $this->_row_end_y );
        $this->_PrintHeaderValues( $pdf, $new );
        $this->EndRow( $pdf );
    }

    protected function _PrintHeaderValues( $pdf, $new ) {
        if ( ( !$this->_subreport ) || $new ) {
            $pdf->SubHeader1();
            $pdf->SubHeader2();
            $pdf->SubHeader3();
            $this->_row_y = $pdf->GetY();
        }
        if ( $this->_supress_header_labels ) {
            $y = $pdf->GetY();
            if ( $y > $this->_row_end_y ) $this->_row_end_y = $y;

        } else {
            $pdf->SetFont( $this->_header_font_name, $this->_header_font_type, $this->_header_font_size );
            foreach ( $this->_columns as $column ) {

                $x = $this->_row_x + $column[ 'offset' ];
                $pdf->SetXY( $x, $this->_row_y );

                $pdf->MultiCell( $column[ 'size' ], $this->_row_height, $column[ 'name' ], 0, $column[ 'align' ], false );
                $y = $pdf->GetY();
                if ( $y > $this->_row_end_y ) $this->_row_end_y = $y;
            }
        }
    }

    protected function _PrintValues( $pdf ) {
        $pdf->SetFont( $this->_font_name, $this->_font_type, $this->_font_size );
        $number = 0;
        foreach ( $this->_values as $value ) {

            $x = $this->_row_x + $this->_columns[ $number ][ 'offset' ];
            $pdf->SetXY( $x, $this->_row_y );

            if ( $this->_columns[ $number ][ 'multicell' ] )
            $pdf->MultiCell( $this->_columns[ $number ][ 'size' ], $this->_row_height, $value[ 'value' ], 0, $this->_columns[ $number ][ 'align' ], false );
            else
            $pdf->FitCell( $this->_columns[ $number ][ 'size' ], $this->_row_height, $value[ 'value' ], 0, 0, $this->_columns[ $number ][ 'align' ], false );

            $y = $pdf->GetY();
            if ( $y > $this->_row_end_y ) $this->_row_end_y = $y;
            $number += 1;
        }
    }

    protected function _PrintBackground( $pdf, $hexColor, $w, $h, $x, $y ) {
        $color = $this->_ColorfromHex( $hexColor );
        $img = imagecreate( $w, $h );

        $background = imagecolorallocate( $img, $color[ 'r' ], $color[ 'g' ], $color[ 'b' ] );
        $pdf->GDImage( $img, $x, $y, $w );
        imagecolordeallocate( $img, $background );
        imagedestroy( $img );

    }

    protected function _ShowBackground( $pdf ) {
        if ( $this->_row_bg != '' ) {
            $w = $this->_offset;
            $h = $this->_row_h;
            $x = $this->_row_x;
            $y = $this->_row_y;
            $this->_PrintBackground( $pdf, $this->_row_bg, $w, $h, $x, $y );
        } else {
            $number = 0;
            foreach ( $this->_values as $value ) {
                $bg = '';
                if ( $value[ 'bg' ] != '' ) $bg = $value[ 'bg' ];
                else if ( $this->_columns[ $number ][ 'bg' ] != '' ) $bg = $this->_columns[ $number ][ 'bg' ];
                if ( $bg != '' ) {

                    $w = $this->_columns[ $number ][ 'size' ];
                    $h = $this->_row_h;
                    $x = $this->_row_x + $this->_columns[ $number ][ 'offset' ];
                    $y = $this->_row_y;

                    $this->_PrintBackground( $pdf, $bg, $w, $h, $x, $y );
                }
                $number += 1;

            }
        }

    }

    //*******************************************************************************
    //Public methods
    //*******************************************************************************

    function SetRowHeight( $height ) {
        $this->_row_height = $height;
    }

    function SetBorderActive( $value ) {
        $this->_border = $value;
    }

    function SetSupressHeaderLabels( $value ) {
        $this->_supress_header_labels = $value;
    }

    function SetHeaderFontName( $name ) {
        $this->_header_font_name = $name;
    }

    function SetHeaderFontType( $type ) {
        $this->_header_font_type = $type;
    }

    function SetHeaderFontSize( $size ) {
        $this->_header_font_size = $size;
    }

    function SetFontName( $name ) {
        $this->_font_name = $name;
    }

    function SetFontType( $type ) {
        $this->_font_type = $type;
    }

    function SetFontSize( $size ) {
        $this->_font_size = $size;
    }

    function AddColumn( $name, $size, $align, $backgroundColor = '', $multicell = true ) {
        $column = array (
            'align' => $align,
            'name' => $name,
            'size' => $size,
            'bg' => $backgroundColor,
            'multicell' => $multicell,
            'offset' => $this->_offset
        );
        $this->_offset += $size;
        array_push( $this->_columns, $column );
    }

    function StartPrinting( $pdf ) {
        $this->_row_x = $pdf->GetX();

        $this->_row_end_y = $pdf->GetY();
        $this->_row_y = $this->_row_end_y;
    }

    function StartRow( $backgroundColor = '' ) {
        $this->_row_bg = $backgroundColor;

        $this->_values = array();
        $this->_row_y = $this->_row_end_y;
        $this->_row_end_y = 0;
    }

    function EndRow( $pdf ) {
        if ( $this->_border ) {

            $pdf->SetXY( $this->_row_x, $this->_row_end_y );

            $pdf->Line( $this->_row_x, $this->_row_y, ( $this->_row_x + $this->_offset ), $this->_row_y );
            $pdf->Line( $this->_row_x, $this->_row_end_y, ( $this->_row_x + $this->_offset ), $this->_row_end_y );
            foreach ( $this->_columns as $column ) {
                $x = $this->_row_x + $column[ 'offset' ];
                $pdf->Line( $x, $this->_row_y, $x, $this->_row_end_y );
            }
            $x = $this->_row_x + $this->_offset;
            $pdf->Line( $x, $this->_row_y, $x, $this->_row_end_y );
        } else {
            $pdf->SetXY( $this->_row_x, $this->_row_end_y );

        }
    }

    function AddValue( $value, $backgroundColor = '' ) {
        $record = array (
            'value' => $value,
            'bg' => $backgroundColor
        );
        array_push( $this->_values, $record );

    }

    function PrintRow( $pdf ) {

        $row_y = $this->_row_y;
        $row_end_y = $this->_row_end_y;
        $tpdf = clone $pdf;
        $pagei = $tpdf->PageNo();
        if ( $this->_first ) {
            $this->_PrintHeader( $tpdf, false );
            $this->_row_y = $tpdf->GetY();
            $this->_row_end_y = $this->_row_y;

        } else {
            if ( $this->_print_subheader1 ) $tpdf->SubHeader1();
            if ( $this->_print_subheader2 ) $tpdf->SubHeader2();
            if ( $this->_print_subheader3 ) $tpdf->SubHeader3();
            $this->_row_y = $tpdf->GetY();
            $this->_row_end_y = $tpdf->GetY();

        }
        $this->_PrintValues( $tpdf );
        $pagef = $tpdf->PageNo();
        if ( $pagei != $pagef ) {
            //New Page
            $pdf->AddPage();
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = $this->_row_y;

            //Row Height
            $tpdf->SetXY( $this->_row_x, $this->_row_y );
            $this->_PrintValues( $tpdf );
            $this->_row_h = $this->_row_end_y - $this->_row_y;

            //Print Header
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = $this->_row_y;

            $this->_PrintHeader( $pdf, true );
            $this->_row_y = $this->_row_end_y;
            $this->_row_end_y = 0;

        } else {
            //Row Height
            $this->_row_h = $this->_row_end_y - $this->_row_y;

            //Restore position
            $this->_row_y = $row_y;
            $this->_row_end_y = $row_end_y;

            if ( $this->_first ) {
                $this->_PrintHeader( $pdf, false );
                $this->_row_y = $this->_row_end_y;
                $this->_row_end_y = 0;

            } else {
                $subheader_printed = false;
                if ( $this->_print_subheader1 ) {
                    $pdf->SubHeader1();
                    $subheader_printed = true;
                }
                if ( $this->_print_subheader2 ) {
                    $pdf->SubHeader2();
                    $subheader_printed = true;
                }
                if ( $this->_print_subheader3 ) {
                    $pdf->SubHeader3();
                    $subheader_printed = true;

                }
                if ( $subheader_printed ) {
                    $this->_row_y = $pdf->GetY();
                    $this->_row_end_y = $pdf->GetY();

                }
            }
        }
        unset( $tpdf );
        //Print Row Values
        $this->_ShowBackground( $pdf );

        $this->_PrintValues( $pdf );
        if ( $this->_first ) $this->_first = false;
        $this->_print_subheader1 = false;
        $this->_print_subheader2 = false;
        $this->_print_subheader3 = false;
    }

    function PrintSubHeader( $pdf, $number ) {
        if ( $number == 1 ) $this->_print_subheader1 = true;
        if ( $number == 2 ) $this->_print_subheader2 = true;
        if ( $number == 3 ) $this->_print_subheader3 = true;
    }

    function PrintSubtotal( $pdf, $number ) {
        $tpdf = clone $pdf;
        $pagei = $tpdf->PageNo();

        if ( $number == 1 ) $tpdf->SubTotal1();
        if ( $number == 2 ) $tpdf->SubTotal2();
        if ( $number == 3 ) $tpdf->SubTotal3();
        $pagef = $tpdf->PageNo();
        if ( $pagei != $pagef ) {
            //New Page
            $pdf->AddPage();
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = $this->_row_y;

            $this->_PrintHeader( $pdf, true );
            $this->_row_y = $this->_row_end_y;
        }
        if ( $number == 1 ) $pdf->SubTotal1();
        if ( $number == 2 ) $pdf->SubTotal2();
        if ( $number == 3 ) $pdf->SubTotal3();
    }

    function StartSubreport() {
        $this->_subreport = true;
        $this->_offset_bkp = $this->_offset;
        $this->_columns_bkp = $this->_columns;
        $this->_offset = 0;
        $this->_columns = array();
        $this->_first = true;

    }

    function EndSubreport() {
        $this->_offset = $this->_offset_bkp;
        $this->_columns = $this->_columns_bkp;
        $this->_subreport = false;

    }

}

class TableFPDFCM {
    protected $_columns = array();
    protected $_columns_bkp = array();
    protected $_values = array();
    protected $_offset = 0;
    protected $_offset_bkp = 0;
    protected $_border = true;
    protected $_supress_header_labels = false;
    protected $_row_height = 0.3;
    protected $_start_x;
    protected $_start_y;
    protected $_row_bg;
    protected $_row_x;
    protected $_row_y;
    protected $_row_end_y;
    protected $_row_h;
    protected $_header_font_name = 'Arial';
    protected $_header_font_type = '';
    protected $_header_font_size = 6;
    protected $_font_name = 'Arial';
    protected $_font_type = '';
    protected $_font_size = 5;
    protected $_first = true;
    protected $_subreport = false;
    protected $_subreport_columns = array();
    protected $_subreport_offset = 0;
    protected $_print_subheader1 = false;
    protected $_print_subheader2 = false;
    protected $_print_subheader3 = false;

    //*******************************************************************************
    //Protected methods
    //*******************************************************************************
    protected function _showLog( $texto ) {
        $fp = fopen( 'log.txt', 'w' );
        fwrite( $fp, $texto );
        fclose( $fp );
    }

    protected function _ColorfromHex( $hex ) {
        $R = hexdec( substr( $hex, 1, 2 ) );
        $G = hexdec( substr( $hex, 3, 2 ) );
        $B = hexdec( substr( $hex, 5, 2 ) );
        $color = array(
            'r' => $R,
            'g' => $G,
            'b' => $B
        );
        return $color;
    }

    protected function _PrintHeader( $pdf, $new ) {
        $row_end_y = $this->_row_end_y;
        $tpdf = clone $pdf;
        $pagei = $tpdf->PageNo();

        $this->_PrintHeaderValues( $tpdf, $new );
        $pagef = $tpdf->PageNo();
        unset( $tpdf );
        if ( $pagei != $pagef ) {
            $pdf->AddPage();
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = 0;

        } else {
            $this->_row_end_y = $row_end_y;

        }
        if ( $this->_border ) $pdf->Line( $this->_row_x, $this->_row_end_y, ( $this->_row_x + $this->_offset ), $this->_row_end_y );
        $this->_PrintHeaderValues( $pdf, $new );
        $this->EndRow( $pdf );
    }

    protected function _PrintHeaderValues( $pdf, $new ) {
        if ( ( !$this->_subreport ) || $new ) {
            $pdf->SubHeader1();
            $pdf->SubHeader2();
            $pdf->SubHeader3();
            $this->_row_y = $pdf->GetY();
        }
        if ( $this->_supress_header_labels ) {
            $y = $pdf->GetY();
            if ( $y > $this->_row_end_y ) $this->_row_end_y = $y;

        } else {
            $pdf->SetFont( $this->_header_font_name, $this->_header_font_type, $this->_header_font_size );
            foreach ( $this->_columns as $column ) {

                $x = $this->_row_x + $column[ 'offset' ];
                $pdf->SetXY( $x, $this->_row_y );

                $pdf->MultiCell( $column[ 'size' ], $this->_row_height, $column[ 'name' ], ( $column[ 'border' ] ?? 0 ), $column[ 'align' ], false );
                $y = $pdf->GetY();
                if ( $y > $this->_row_end_y ) $this->_row_end_y = $y;
            }
        }
    }

    protected function _PrintValues( $pdf ) {
        $pdf->SetFont( $this->_font_name, $this->_font_type, $this->_font_size );
        $number = 0;
        foreach ( $this->_values as $value ) {

            $x = $this->_row_x + $this->_columns[ $number ][ 'offset' ];
            $pdf->SetXY( $x, $this->_row_y );

            if ( $this->_columns[ $number ][ 'multicell' ] )
            $pdf->MultiCell( $this->_columns[ $number ][ 'size' ], $this->_row_height, $value[ 'value' ], 0, $this->_columns[ $number ][ 'align' ], false );
            else
            $pdf->FitCell( $this->_columns[ $number ][ 'size' ], $this->_row_height, $value[ 'value' ], 0, 0, $this->_columns[ $number ][ 'align' ], false );

            $y = $pdf->GetY();
            if ( $y > $this->_row_end_y ) $this->_row_end_y = $y;
            $number += 1;
        }
    }

    protected function _PrintBackground( $pdf, $hexColor, $w, $h, $x, $y ) {
        $color = $this->_ColorfromHex( $hexColor );
        $img = imagecreate( $w, $h );

        $background = imagecolorallocate( $img, $color[ 'r' ], $color[ 'g' ], $color[ 'b' ] );
        $pdf->GDImage( $img, $x, $y, $w );
        imagecolordeallocate( $img, $background );
        imagedestroy( $img );

    }

    protected function _ShowBackground( $pdf ) {
        if ( $this->_row_bg != '' ) {
            $w = $this->_offset;
            $h = $this->_row_h;
            $x = $this->_row_x;
            $y = $this->_row_y;
            $this->_PrintBackground( $pdf, $this->_row_bg, $w, $h, $x, $y );
        } else {
            $number = 0;
            foreach ( $this->_values as $value ) {
                $bg = '';
                if ( $value[ 'bg' ] != '' ) $bg = $value[ 'bg' ];
                else if ( $this->_columns[ $number ][ 'bg' ] != '' ) $bg = $this->_columns[ $number ][ 'bg' ];
                if ( $bg != '' ) {

                    $w = $this->_columns[ $number ][ 'size' ];
                    $h = $this->_row_h;
                    $x = $this->_row_x + $this->_columns[ $number ][ 'offset' ];
                    $y = $this->_row_y;

                    $this->_PrintBackground( $pdf, $bg, $w, $h, $x, $y );
                }
                $number += 1;

            }
        }

    }

    //*******************************************************************************
    //Public methods
    //*******************************************************************************

    function SetRowHeight( $height ) {
        $this->_row_height = $height;
    }

    function SetBorderActive( $value ) {
        $this->_border = $value;
    }

    function SetSupressHeaderLabels( $value ) {
        $this->_supress_header_labels = $value;

    }

    function SetHeaderFontName( $name ) {
        $this->_header_font_name = $name;
    }

    function SetHeaderFontType( $type ) {
        $this->_font_type = $type;
    }

    function SetHeaderFontSize( $size ) {
        $this->_header_font_size = $size;
    }

    function SetFontName( $name ) {
        $this->_font_name = $name;
    }

    function SetFontType( $type ) {
        $this->_font_type = $type;
    }

    function SetFontSize( $size ) {
        $this->_font_size = $size;
    }

    function AddColumn( $name, $size, $align, $backgroundColor = '', $multicell = true, $border = 0 ) {
        $column = array (
            'align' => $align,
            'name' => $name,
            'size' => $size,
            'bg' => $backgroundColor,
            'multicell' => $multicell,
            'offset' => $this->_offset,
            'border'=>$border
        );
        $this->_offset += $size;
        array_push( $this->_columns, $column );
    }

    function StartPrinting( $pdf ) {
        $this->_row_x = $pdf->GetX();

        $this->_row_end_y = $pdf->GetY();
        $this->_row_y = $this->_row_end_y;
    }

    function StartRow( $backgroundColor = '' ) {
        $this->_row_bg = $backgroundColor;

        $this->_values = array();
        $this->_row_y = $this->_row_end_y;
        $this->_row_end_y = 0;
    }

    function EndRow( $pdf ) {
        if ( $this->_border ) {

            $pdf->SetXY( $this->_row_x, $this->_row_end_y );

            $pdf->Line( $this->_row_x, $this->_row_y, ( $this->_row_x + $this->_offset ), $this->_row_y );
            $pdf->Line( $this->_row_x, $this->_row_end_y, ( $this->_row_x + $this->_offset ), $this->_row_end_y );
            foreach ( $this->_columns as $column ) {
                $x = $this->_row_x + $column[ 'offset' ];
                $pdf->Line( $x, $this->_row_y, $x, $this->_row_end_y );
            }
            $x = $this->_row_x + $this->_offset;
            $pdf->Line( $x, $this->_row_y, $x, $this->_row_end_y );
        } else {
            $pdf->SetXY( $this->_row_x, $this->_row_end_y );

        }
    }

    function AddValue( $value, $backgroundColor = '' ) {
        $record = array (
            'value' => $value,
            'bg' => $backgroundColor
        );
        array_push( $this->_values, $record );

    }

    function PrintRow( $pdf ) {

        $row_y = $this->_row_y;
        $row_end_y = $this->_row_end_y;
        $tpdf = clone $pdf;
        $pagei = $tpdf->PageNo();
        if ( $this->_first ) {
            $this->_PrintHeader( $tpdf, false );
            $this->_row_y = $tpdf->GetY();
            $this->_row_end_y = $this->_row_y;

        } else {
            if ( $this->_print_subheader1 ) $tpdf->SubHeader1();
            if ( $this->_print_subheader2 ) $tpdf->SubHeader2();
            if ( $this->_print_subheader3 ) $tpdf->SubHeader3();
            $this->_row_y = $tpdf->GetY();
            $this->_row_end_y = $tpdf->GetY();

        }
        $this->_PrintValues( $tpdf );
        $pagef = $tpdf->PageNo();
        if ( $pagei != $pagef ) {
            //New Page
            $pdf->AddPage();
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = $this->_row_y;

            //Row Height
            $tpdf->SetXY( $this->_row_x, $this->_row_y );
            $this->_PrintValues( $tpdf );
            $this->_row_h = $this->_row_end_y - $this->_row_y;

            //Print Header
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = $this->_row_y;

            $this->_PrintHeader( $pdf, true );
            $this->_row_y = $this->_row_end_y;
            $this->_row_end_y = 0;

        } else {
            //Row Height
            $this->_row_h = $this->_row_end_y - $this->_row_y;

            //Restore position
            $this->_row_y = $row_y;
            $this->_row_end_y = $row_end_y;

            if ( $this->_first ) {
                $this->_PrintHeader( $pdf, false );
                $this->_row_y = $this->_row_end_y;
                $this->_row_end_y = 0;

            } else {
                $subheader_printed = false;
                if ( $this->_print_subheader1 ) {
                    $pdf->SubHeader1();
                    $subheader_printed = true;
                }
                if ( $this->_print_subheader2 ) {
                    $pdf->SubHeader2();
                    $subheader_printed = true;
                }
                if ( $this->_print_subheader3 ) {
                    $pdf->SubHeader3();
                    $subheader_printed = true;

                }
                if ( $subheader_printed ) {
                    $this->_row_y = $pdf->GetY();
                    $this->_row_end_y = $pdf->GetY();

                }
            }
        }
        unset( $tpdf );
        //Print Row Values
        $this->_ShowBackground( $pdf );

        $this->_PrintValues( $pdf );
        if ( $this->_first ) $this->_first = false;
        $this->_print_subheader1 = false;
        $this->_print_subheader2 = false;
        $this->_print_subheader3 = false;
    }

    function PrintSubHeader( $pdf, $number ) {
        if ( $number == 1 ) $this->_print_subheader1 = true;
        if ( $number == 2 ) $this->_print_subheader2 = true;
        if ( $number == 3 ) $this->_print_subheader3 = true;
    }

    function PrintSubtotal( $pdf, $number ) {
        $tpdf = clone $pdf;
        $pagei = $tpdf->PageNo();

        if ( $number == 1 ) $tpdf->SubTotal1();
        if ( $number == 2 ) $tpdf->SubTotal2();
        if ( $number == 3 ) $tpdf->SubTotal3();
        $pagef = $tpdf->PageNo();
        if ( $pagei != $pagef ) {
            //New Page
            $pdf->AddPage();
            $this->_row_x = $pdf->GetX();
            $this->_row_y = $pdf->GetY();
            $this->_row_end_y = $this->_row_y;

            $this->_PrintHeader( $pdf, true );
            $this->_row_y = $this->_row_end_y;
        }
        if ( $number == 1 ) $pdf->SubTotal1();
        if ( $number == 2 ) $pdf->SubTotal2();
        if ( $number == 3 ) $pdf->SubTotal3();
    }

    function StartSubreport() {
        $this->_subreport = true;
        $this->_offset_bkp = $this->_offset;
        $this->_columns_bkp = $this->_columns;
        $this->_offset = 0;
        $this->_columns = array();
        $this->_first = true;

    }

    function EndSubreport() {
        $this->_offset = $this->_offset_bkp;
        $this->_columns = $this->_columns_bkp;
        $this->_subreport = false;

    }

}
