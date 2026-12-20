--
-- PostgreSQL database dump
--

\restrict 3TQEyuLP0FpIR8nRXRog99YZgTiqhO5sSguU35hJcEGLhedAo2sp5VSAQJjx2XZ

-- Dumped from database version 19.0
-- Dumped by pg_dump version 19.0

-- Started on 2026-12-20 07:07:57

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- TOC entry 261 (class 1255 OID 16697)
-- Name: fn_trg_detail_pesanan(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_detail_pesanan() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_harga DECIMAL(12,2);
BEGIN
  SELECT Harga INTO v_harga FROM Produk WHERE ProdukID = NEW.ProdukID;
  NEW.Subtotal := NEW.Jumlah * v_harga;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_detail_pesanan() OWNER TO postgres;

--
-- TOC entry 264 (class 1255 OID 16717)
-- Name: fn_trg_gift(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_gift() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_tipe VARCHAR(10);
  v_stok INT;
BEGIN
  IF (TG_OP = 'INSERT') THEN
    SELECT Tipe_Pelanggan INTO v_tipe FROM Pelanggan WHERE PelangganID = NEW.PelangganID;
    IF v_tipe <> 'Langganan' THEN
      RAISE EXCEPTION 'Gift hanya dapat diberikan kepada pelanggan Langganan';
    END IF;
    SELECT Stok_Gift INTO v_stok FROM Gift WHERE GiftID = NEW.GiftID;
    IF v_stok < NEW.Jumlah THEN
      RAISE EXCEPTION 'Stok gift tidak mencukupi';
    END IF;
    UPDATE Gift SET Stok_Gift = Stok_Gift - NEW.Jumlah WHERE GiftID = NEW.GiftID;
    RETURN NEW;
  ELSIF (TG_OP = 'DELETE') THEN
    UPDATE Gift SET Stok_Gift = Stok_Gift + OLD.Jumlah WHERE GiftID = OLD.GiftID;
    RETURN OLD;
  END IF;
  RETURN NULL;
END;
$$;


ALTER FUNCTION public.fn_trg_gift() OWNER TO postgres;

--
-- TOC entry 263 (class 1255 OID 16701)
-- Name: fn_trg_pembayaran(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_pembayaran() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_total  DECIMAL(12,2);
  v_status VARCHAR(10);
  v_bayar  DECIMAL(12,2);
BEGIN
  SELECT Total_Harga, Status_Pesanan INTO v_total, v_status
    FROM Pesanan WHERE PesananID = NEW.PesananID;
    
  IF v_status = 'Dibatalkan' THEN
    RAISE EXCEPTION 'Pesanan yang dibatalkan tidak dapat dibayar';
  END IF;
  
  SELECT COALESCE(SUM(Jumlah_Pembayaran),0) INTO v_bayar
    FROM Pembayaran WHERE PesananID = NEW.PesananID;
    
  IF v_bayar + NEW.Jumlah_Pembayaran > v_total THEN
    RAISE EXCEPTION 'Total pembayaran melebihi Total_Harga pesanan';
  END IF;
  
  IF v_bayar + NEW.Jumlah_Pembayaran = v_total THEN
    NEW.Status_Pembayaran := 'Lunas';
  ELSE
    NEW.Status_Pembayaran := 'Sebagian';
  END IF;
  
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_pembayaran() OWNER TO postgres;

--
-- TOC entry 282 (class 1255 OID 16713)
-- Name: fn_trg_pengembalian_galon(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_pengembalian_galon() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_jml     INT;
  v_kembali INT;
BEGIN
  SELECT Jumlah_Galon INTO v_jml FROM Pinjaman_Galon WHERE PinjamanID = NEW.PinjamanID;
  SELECT COALESCE(SUM(Jumlah_Kembali),0) INTO v_kembali
    FROM Pengembalian_Galon WHERE PinjamanID = NEW.PinjamanID;
  IF v_kembali + NEW.Jumlah_Kembali > v_jml THEN
    RAISE EXCEPTION 'Jumlah pengembalian melebihi jumlah galon yang dipinjam';
  END IF;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_pengembalian_galon() OWNER TO postgres;

--
-- TOC entry 267 (class 1255 OID 16705)
-- Name: fn_trg_pengiriman_bi(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_pengiriman_bi() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_status VARCHAR(10);
BEGIN
  SELECT Status_Pesanan INTO v_status FROM Pesanan WHERE PesananID = NEW.PesananID;
  IF v_status = 'Dibatalkan' THEN
    RAISE EXCEPTION 'Pesanan yang dibatalkan tidak dapat dikirim';
  END IF;
  IF NEW.Status_Kirim IN ('Dikirim','Diterima') AND NEW.Tanggal_Kirim IS NULL THEN
    NEW.Tanggal_Kirim := CURRENT_TIMESTAMP;
  END IF;
  IF NEW.Status_Kirim = 'Diterima' AND NEW.Tanggal_Terima IS NULL THEN
    NEW.Tanggal_Terima := CURRENT_TIMESTAMP;
  END IF;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_pengiriman_bi() OWNER TO postgres;

--
-- TOC entry 276 (class 1255 OID 16707)
-- Name: fn_trg_pengiriman_bu(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_pengiriman_bu() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
  IF NEW.Status_Kirim IN ('Dikirim','Diterima') AND NEW.Tanggal_Kirim IS NULL THEN
    NEW.Tanggal_Kirim := CURRENT_TIMESTAMP;
  END IF;
  IF NEW.Status_Kirim = 'Diterima' AND NEW.Tanggal_Terima IS NULL THEN
    NEW.Tanggal_Terima := CURRENT_TIMESTAMP;
  END IF;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_pengiriman_bu() OWNER TO postgres;

--
-- TOC entry 280 (class 1255 OID 16709)
-- Name: fn_trg_pengiriman_sync_pesanan(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_pengiriman_sync_pesanan() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
  IF NEW.Status_Kirim = 'Dikirim' THEN
    UPDATE Pesanan SET Status_Pesanan = 'Dikirim'
     WHERE PesananID = NEW.PesananID AND Status_Pesanan IN ('Baru','Diproses');
  ELSIF NEW.Status_Kirim = 'Diterima' THEN
    UPDATE Pesanan SET Status_Pesanan = 'Selesai'
     WHERE PesananID = NEW.PesananID AND Status_Pesanan IN ('Baru','Diproses','Dikirim');
  END IF;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_pengiriman_sync_pesanan() OWNER TO postgres;

--
-- TOC entry 266 (class 1255 OID 16703)
-- Name: fn_trg_pesanan_status(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_pesanan_status() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
  IF OLD.Status_Pesanan IN ('Selesai','Dibatalkan') AND NEW.Status_Pesanan <> OLD.Status_Pesanan THEN
    RAISE EXCEPTION 'Pesanan berstatus final tidak dapat diubah statusnya';
  END IF;

  IF OLD.Status_Pesanan = 'Baru' AND NEW.Status_Pesanan IN ('Diproses','Dikirim','Selesai') THEN
    IF EXISTS (SELECT 1
                 FROM Detail_Pesanan d
                 LEFT JOIN Stok s ON s.GudangID = NEW.GudangID AND s.ProdukID = d.ProdukID
                WHERE d.PesananID = NEW.PesananID
                  AND COALESCE(s.Jumlah_Stok,0) < d.Jumlah) THEN
      RAISE EXCEPTION 'Stok gudang tidak mencukupi untuk memproses pesanan';
    END IF;
    
    UPDATE Stok s 
       SET Jumlah_Stok = s.Jumlah_Stok - d.Jumlah
     FROM Detail_Pesanan d 
     WHERE s.GudangID = NEW.GudangID AND s.ProdukID = d.ProdukID AND d.PesananID = NEW.PesananID;
  END IF;

  IF OLD.Status_Pesanan IN ('Diproses','Dikirim') AND NEW.Status_Pesanan = 'Dibatalkan' THEN
    UPDATE Stok s 
       SET Jumlah_Stok = s.Jumlah_Stok + d.Jumlah
     FROM Detail_Pesanan d 
     WHERE s.GudangID = NEW.GudangID AND s.ProdukID = d.ProdukID AND d.PesananID = NEW.PesananID;
  END IF;

  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_pesanan_status() OWNER TO postgres;

--
-- TOC entry 281 (class 1255 OID 16711)
-- Name: fn_trg_pinjaman_galon(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_pinjaman_galon() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_pel INT;
BEGIN
  SELECT p.PelangganID INTO v_pel
    FROM Pengiriman g JOIN Pesanan p ON p.PesananID = g.PesananID
   WHERE g.PengirimanID = NEW.PengirimanID;
  IF v_pel IS NOT NULL AND v_pel <> NEW.PelangganID THEN
    RAISE EXCEPTION 'Peminjam harus sama dengan pelanggan pada pesanan pengiriman tersebut';
  END IF;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_pinjaman_galon() OWNER TO postgres;

--
-- TOC entry 283 (class 1255 OID 16715)
-- Name: fn_trg_status_pinjaman_sync(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_status_pinjaman_sync() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_target_id INT;
  v_total_kembali INT;
  v_jml_galon INT;
BEGIN
  IF (TG_OP = 'DELETE') THEN
    v_target_id := OLD.PinjamanID;
  ELSE
    v_target_id := NEW.PinjamanID;
  END IF;

  SELECT Jumlah_Galon INTO v_jml_galon FROM Pinjaman_Galon WHERE PinjamanID = v_target_id;
  SELECT COALESCE(SUM(Jumlah_Kembali),0) INTO v_total_kembali FROM Pengembalian_Galon WHERE PinjamanID = v_target_id;

  UPDATE Pinjaman_Galon 
     SET Status_Pinjaman = CASE
           WHEN v_total_kembali = 0 THEN 'Dipinjam'
           WHEN v_total_kembali >= v_jml_galon THEN 'Lunas' 
           ELSE 'Sebagian' END
   WHERE PinjamanID = v_target_id;

  IF (TG_OP = 'DELETE') THEN
    RETURN OLD;
  END IF;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_status_pinjaman_sync() OWNER TO postgres;

--
-- TOC entry 262 (class 1255 OID 16699)
-- Name: fn_trg_total_pesanan(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_trg_total_pesanan() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  v_target_id INT;
BEGIN
  IF (TG_OP = 'DELETE') THEN
    v_target_id := OLD.PesananID;
  ELSE
    v_target_id := NEW.PesananID;
  END IF;

  UPDATE Pesanan 
     SET Total_Harga = (SELECT COALESCE(SUM(Subtotal),0) FROM Detail_Pesanan WHERE PesananID = v_target_id)
   WHERE PesananID = v_target_id;
   
  IF (TG_OP = 'DELETE') THEN
    RETURN OLD;
  END IF;
  RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_trg_total_pesanan() OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 242 (class 1259 OID 16501)
-- Name: detail_pesanan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.detail_pesanan (
    detail_pesananid integer NOT NULL,
    pesananid integer NOT NULL,
    produkid integer NOT NULL,
    jumlah integer NOT NULL,
    subtotal numeric(12,2) DEFAULT 0 NOT NULL,
    CONSTRAINT ck_detail_jumlah CHECK ((jumlah > 0))
);


ALTER TABLE public.detail_pesanan OWNER TO postgres;

--
-- TOC entry 241 (class 1259 OID 16500)
-- Name: detail_pesanan_detail_pesananid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.detail_pesanan_detail_pesananid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.detail_pesanan_detail_pesananid_seq OWNER TO postgres;

--
-- TOC entry 5273 (class 0 OID 0)
-- Dependencies: 241
-- Name: detail_pesanan_detail_pesananid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.detail_pesanan_detail_pesananid_seq OWNED BY public.detail_pesanan.detail_pesananid;


--
-- TOC entry 236 (class 1259 OID 16449)
-- Name: event; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.event (
    eventid integer NOT NULL,
    nama_event character varying(100) NOT NULL,
    tanggal_event date NOT NULL,
    keterangan character varying(255)
);


ALTER TABLE public.event OWNER TO postgres;

--
-- TOC entry 235 (class 1259 OID 16448)
-- Name: event_eventid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.event_eventid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.event_eventid_seq OWNER TO postgres;

--
-- TOC entry 5274 (class 0 OID 0)
-- Dependencies: 235
-- Name: event_eventid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.event_eventid_seq OWNED BY public.event.eventid;


--
-- TOC entry 238 (class 1259 OID 16459)
-- Name: gift; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.gift (
    giftid integer NOT NULL,
    nama_gift character varying(100) NOT NULL,
    stok_gift integer DEFAULT 0 NOT NULL,
    harga_satuan numeric(12,2) NOT NULL,
    CONSTRAINT ck_gift_harga CHECK ((harga_satuan >= (0)::numeric)),
    CONSTRAINT ck_gift_stok CHECK ((stok_gift >= 0))
);


ALTER TABLE public.gift OWNER TO postgres;

--
-- TOC entry 237 (class 1259 OID 16458)
-- Name: gift_giftid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.gift_giftid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.gift_giftid_seq OWNER TO postgres;

--
-- TOC entry 5275 (class 0 OID 0)
-- Dependencies: 237
-- Name: gift_giftid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.gift_giftid_seq OWNED BY public.gift.giftid;


--
-- TOC entry 232 (class 1259 OID 16423)
-- Name: gudang; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.gudang (
    gudangid integer NOT NULL,
    nama_gudang character varying(100) NOT NULL,
    alamat character varying(255),
    penanggung_jawab character varying(100)
);


ALTER TABLE public.gudang OWNER TO postgres;

--
-- TOC entry 231 (class 1259 OID 16422)
-- Name: gudang_gudangid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.gudang_gudangid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.gudang_gudangid_seq OWNER TO postgres;

--
-- TOC entry 5276 (class 0 OID 0)
-- Dependencies: 231
-- Name: gudang_gudangid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.gudang_gudangid_seq OWNED BY public.gudang.gudangid;


--
-- TOC entry 234 (class 1259 OID 16434)
-- Name: kurir; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kurir (
    kuririd integer NOT NULL,
    nama_kurir character varying(100) NOT NULL,
    no_hp_kurir character varying(15) NOT NULL,
    plat_kendaraan character varying(12) NOT NULL
);


ALTER TABLE public.kurir OWNER TO postgres;

--
-- TOC entry 233 (class 1259 OID 16433)
-- Name: kurir_kuririd_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.kurir_kuririd_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kurir_kuririd_seq OWNER TO postgres;

--
-- TOC entry 5277 (class 0 OID 0)
-- Dependencies: 233
-- Name: kurir_kuririd_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.kurir_kuririd_seq OWNED BY public.kurir.kuririd;


--
-- TOC entry 228 (class 1259 OID 16392)
-- Name: pelanggan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pelanggan (
    pelangganid integer NOT NULL,
    nama_pelanggan character varying(100) NOT NULL,
    alamat character varying(255) NOT NULL,
    no_hp_pelanggan character varying(15) NOT NULL,
    tipe_pelanggan character varying(10) DEFAULT 'Umum'::character varying NOT NULL,
    tanggal_daftar date DEFAULT CURRENT_DATE NOT NULL,
    CONSTRAINT ck_pelanggan_tipe CHECK (((tipe_pelanggan)::text = ANY ((ARRAY['Langganan'::character varying, 'Umum'::character varying])::text[])))
);


ALTER TABLE public.pelanggan OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 16391)
-- Name: pelanggan_pelangganid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pelanggan_pelangganid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pelanggan_pelangganid_seq OWNER TO postgres;

--
-- TOC entry 5278 (class 0 OID 0)
-- Dependencies: 227
-- Name: pelanggan_pelangganid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pelanggan_pelangganid_seq OWNED BY public.pelanggan.pelangganid;


--
-- TOC entry 246 (class 1259 OID 16553)
-- Name: pembayaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pembayaran (
    pembayaranid integer NOT NULL,
    pesananid integer NOT NULL,
    tanggal_pembayaran date NOT NULL,
    metode_pembayaran character varying(10) NOT NULL,
    jumlah_pembayaran numeric(12,2) NOT NULL,
    status_pembayaran character varying(10) DEFAULT 'Sebagian'::character varying NOT NULL,
    CONSTRAINT ck_pembayaran_jumlah CHECK ((jumlah_pembayaran > (0)::numeric)),
    CONSTRAINT ck_pembayaran_metode CHECK (((metode_pembayaran)::text = ANY ((ARRAY['Tunai'::character varying, 'Transfer'::character varying, 'QRIS'::character varying])::text[]))),
    CONSTRAINT ck_pembayaran_status CHECK (((status_pembayaran)::text = ANY ((ARRAY['Sebagian'::character varying, 'Lunas'::character varying])::text[])))
);


ALTER TABLE public.pembayaran OWNER TO postgres;

--
-- TOC entry 245 (class 1259 OID 16552)
-- Name: pembayaran_pembayaranid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pembayaran_pembayaranid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pembayaran_pembayaranid_seq OWNER TO postgres;

--
-- TOC entry 5279 (class 0 OID 0)
-- Dependencies: 245
-- Name: pembayaran_pembayaranid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pembayaran_pembayaranid_seq OWNED BY public.pembayaran.pembayaranid;


--
-- TOC entry 254 (class 1259 OID 16657)
-- Name: pemberian_gift; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pemberian_gift (
    pemberian_giftid integer NOT NULL,
    eventid integer NOT NULL,
    pelangganid integer NOT NULL,
    giftid integer NOT NULL,
    jumlah integer NOT NULL,
    tanggal_diberikan date NOT NULL,
    CONSTRAINT ck_pg_jumlah CHECK ((jumlah > 0))
);


ALTER TABLE public.pemberian_gift OWNER TO postgres;

--
-- TOC entry 253 (class 1259 OID 16656)
-- Name: pemberian_gift_pemberian_giftid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pemberian_gift_pemberian_giftid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pemberian_gift_pemberian_giftid_seq OWNER TO postgres;

--
-- TOC entry 5280 (class 0 OID 0)
-- Dependencies: 253
-- Name: pemberian_gift_pemberian_giftid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pemberian_gift_pemberian_giftid_seq OWNED BY public.pemberian_gift.pemberian_giftid;


--
-- TOC entry 250 (class 1259 OID 16603)
-- Name: pengembalian_galon; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengembalian_galon (
    pengembalianid integer NOT NULL,
    pinjamanid integer NOT NULL,
    kuririd integer,
    tanggal_kembali date NOT NULL,
    jumlah_kembali integer NOT NULL,
    kondisi character varying(10) NOT NULL,
    CONSTRAINT ck_pengembalian_jumlah CHECK ((jumlah_kembali > 0)),
    CONSTRAINT ck_pengembalian_kondisi CHECK (((kondisi)::text = ANY ((ARRAY['Baik'::character varying, 'Rusak'::character varying, 'Hilang'::character varying])::text[])))
);


ALTER TABLE public.pengembalian_galon OWNER TO postgres;

--
-- TOC entry 249 (class 1259 OID 16602)
-- Name: pengembalian_galon_pengembalianid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pengembalian_galon_pengembalianid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengembalian_galon_pengembalianid_seq OWNER TO postgres;

--
-- TOC entry 5281 (class 0 OID 0)
-- Dependencies: 249
-- Name: pengembalian_galon_pengembalianid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pengembalian_galon_pengembalianid_seq OWNED BY public.pengembalian_galon.pengembalianid;


--
-- TOC entry 244 (class 1259 OID 16527)
-- Name: pengiriman; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengiriman (
    pengirimanid integer NOT NULL,
    pesananid integer NOT NULL,
    kuririd integer NOT NULL,
    tanggal_kirim timestamp without time zone,
    tanggal_terima timestamp without time zone,
    status_kirim character varying(10) DEFAULT 'Diproses'::character varying NOT NULL,
    CONSTRAINT ck_pengiriman_status CHECK (((status_kirim)::text = ANY ((ARRAY['Diproses'::character varying, 'Dikirim'::character varying, 'Diterima'::character varying, 'Gagal'::character varying])::text[]))),
    CONSTRAINT ck_pengiriman_tgl CHECK ((tanggal_terima >= tanggal_kirim))
);


ALTER TABLE public.pengiriman OWNER TO postgres;

--
-- TOC entry 243 (class 1259 OID 16526)
-- Name: pengiriman_pengirimanid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pengiriman_pengirimanid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengiriman_pengirimanid_seq OWNER TO postgres;

--
-- TOC entry 5282 (class 0 OID 0)
-- Dependencies: 243
-- Name: pengiriman_pengirimanid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pengiriman_pengirimanid_seq OWNED BY public.pengiriman.pengirimanid;


--
-- TOC entry 240 (class 1259 OID 16473)
-- Name: pesanan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pesanan (
    pesananid integer NOT NULL,
    pelangganid integer NOT NULL,
    gudangid integer NOT NULL,
    tanggal_pesan timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    total_harga numeric(12,2) DEFAULT 0 NOT NULL,
    status_pesanan character varying(10) DEFAULT 'Baru'::character varying NOT NULL,
    CONSTRAINT ck_pesanan_status CHECK (((status_pesanan)::text = ANY ((ARRAY['Baru'::character varying, 'Diproses'::character varying, 'Dikirim'::character varying, 'Selesai'::character varying, 'Dibatalkan'::character varying])::text[]))),
    CONSTRAINT ck_pesanan_total CHECK ((total_harga >= (0)::numeric))
);


ALTER TABLE public.pesanan OWNER TO postgres;

--
-- TOC entry 239 (class 1259 OID 16472)
-- Name: pesanan_pesananid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pesanan_pesananid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pesanan_pesananid_seq OWNER TO postgres;

--
-- TOC entry 5283 (class 0 OID 0)
-- Dependencies: 239
-- Name: pesanan_pesananid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pesanan_pesananid_seq OWNED BY public.pesanan.pesananid;


--
-- TOC entry 248 (class 1259 OID 16575)
-- Name: pinjaman_galon; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pinjaman_galon (
    pinjamanid integer NOT NULL,
    pelangganid integer NOT NULL,
    pengirimanid integer NOT NULL,
    jumlah_galon integer NOT NULL,
    deposit numeric(12,2) NOT NULL,
    tanggal_pinjam date NOT NULL,
    status_pinjaman character varying(10) DEFAULT 'Dipinjam'::character varying NOT NULL,
    CONSTRAINT ck_pinjaman_deposit CHECK ((deposit >= (0)::numeric)),
    CONSTRAINT ck_pinjaman_jumlah CHECK ((jumlah_galon > 0)),
    CONSTRAINT ck_pinjaman_status CHECK (((status_pinjaman)::text = ANY ((ARRAY['Dipinjam'::character varying, 'Sebagian'::character varying, 'Lunas'::character varying])::text[])))
);


ALTER TABLE public.pinjaman_galon OWNER TO postgres;

--
-- TOC entry 247 (class 1259 OID 16574)
-- Name: pinjaman_galon_pinjamanid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pinjaman_galon_pinjamanid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pinjaman_galon_pinjamanid_seq OWNER TO postgres;

--
-- TOC entry 5284 (class 0 OID 0)
-- Dependencies: 247
-- Name: pinjaman_galon_pinjamanid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pinjaman_galon_pinjamanid_seq OWNED BY public.pinjaman_galon.pinjamanid;


--
-- TOC entry 230 (class 1259 OID 16410)
-- Name: produk; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.produk (
    produkid integer NOT NULL,
    nama_produk character varying(100) NOT NULL,
    jenis character varying(30) NOT NULL,
    ukuran character varying(20) NOT NULL,
    harga numeric(12,2) NOT NULL,
    CONSTRAINT ck_produk_harga CHECK ((harga > (0)::numeric))
);


ALTER TABLE public.produk OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 16409)
-- Name: produk_produkid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.produk_produkid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.produk_produkid_seq OWNER TO postgres;

--
-- TOC entry 5285 (class 0 OID 0)
-- Dependencies: 229
-- Name: produk_produkid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.produk_produkid_seq OWNED BY public.produk.produkid;


--
-- TOC entry 252 (class 1259 OID 16627)
-- Name: stok; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.stok (
    stokid integer NOT NULL,
    gudangid integer NOT NULL,
    produkid integer NOT NULL,
    jumlah_stok integer DEFAULT 0 NOT NULL,
    stok_minimum integer DEFAULT 0 NOT NULL,
    tanggal_update timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT ck_stok_jumlah CHECK ((jumlah_stok >= 0)),
    CONSTRAINT ck_stok_min CHECK ((stok_minimum >= 0))
);


ALTER TABLE public.stok OWNER TO postgres;

--
-- TOC entry 251 (class 1259 OID 16626)
-- Name: stok_stokid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.stok_stokid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.stok_stokid_seq OWNER TO postgres;

--
-- TOC entry 5286 (class 0 OID 0)
-- Dependencies: 251
-- Name: stok_stokid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.stok_stokid_seq OWNED BY public.stok.stokid;


--
-- TOC entry 257 (class 1259 OID 16730)
-- Name: v_galon_beredar; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_galon_beredar AS
 SELECT pl.pelangganid,
    pl.nama_pelanggan,
    sum(pj.jumlah_galon) AS total_dipinjam,
    COALESCE(sum(k.kembali), (0)::numeric) AS total_kembali,
    ((sum(pj.jumlah_galon))::numeric - COALESCE(sum(k.kembali), (0)::numeric)) AS galon_beredar,
    sum(
        CASE
            WHEN ((pj.status_pinjaman)::text <> 'Lunas'::text) THEN pj.deposit
            ELSE (0)::numeric
        END) AS deposit_ditahan
   FROM ((public.pinjaman_galon pj
     JOIN public.pelanggan pl ON ((pl.pelangganid = pj.pelangganid)))
     LEFT JOIN ( SELECT pengembalian_galon.pinjamanid,
            sum(pengembalian_galon.jumlah_kembali) AS kembali
           FROM public.pengembalian_galon
          GROUP BY pengembalian_galon.pinjamanid) k ON ((k.pinjamanid = pj.pinjamanid)))
  GROUP BY pl.pelangganid, pl.nama_pelanggan
 HAVING (((sum(pj.jumlah_galon))::numeric - COALESCE(sum(k.kembali), (0)::numeric)) > (0)::numeric);


ALTER VIEW public.v_galon_beredar OWNER TO postgres;

--
-- TOC entry 255 (class 1259 OID 16720)
-- Name: v_piutang; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_piutang AS
 SELECT p.pesananid,
    pl.pelangganid,
    pl.nama_pelanggan,
    pl.tipe_pelanggan,
    p.tanggal_pesan,
    p.status_pesanan,
    p.total_harga,
    COALESCE(sum(b.jumlah_pembayaran), (0)::numeric) AS total_dibayar,
    (p.total_harga - COALESCE(sum(b.jumlah_pembayaran), (0)::numeric)) AS sisa_tagihan
   FROM ((public.pesanan p
     JOIN public.pelanggan pl ON ((pl.pelangganid = p.pelangganid)))
     LEFT JOIN public.pembayaran b ON ((b.pesananid = p.pesananid)))
  WHERE ((p.status_pesanan)::text <> 'Dibatalkan'::text)
  GROUP BY p.pesananid, pl.pelangganid, pl.nama_pelanggan, pl.tipe_pelanggan, p.tanggal_pesan, p.status_pesanan, p.total_harga
 HAVING ((p.total_harga - COALESCE(sum(b.jumlah_pembayaran), (0)::numeric)) > (0)::numeric);


ALTER VIEW public.v_piutang OWNER TO postgres;

--
-- TOC entry 258 (class 1259 OID 16735)
-- Name: v_status_pesanan; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_status_pesanan AS
 SELECT p.pesananid,
    pl.nama_pelanggan,
    g.nama_gudang,
    p.tanggal_pesan,
    p.total_harga,
    p.status_pesanan,
    k.nama_kurir,
    pg.status_kirim,
    pg.tanggal_kirim,
    pg.tanggal_terima,
    COALESCE(b.dibayar, (0)::numeric) AS total_dibayar,
    (p.total_harga - COALESCE(b.dibayar, (0)::numeric)) AS sisa_tagihan,
        CASE
            WHEN (COALESCE(b.dibayar, (0)::numeric) = (0)::numeric) THEN 'Belum Bayar'::text
            WHEN (COALESCE(b.dibayar, (0)::numeric) < p.total_harga) THEN 'Sebagian'::text
            ELSE 'Lunas'::text
        END AS status_bayar
   FROM (((((public.pesanan p
     JOIN public.pelanggan pl ON (((pl.pelangganid = pl.pelangganid) AND (pl.pelangganid = p.pelangganid))))
     JOIN public.gudang g ON ((g.gudangid = p.gudangid)))
     LEFT JOIN public.pengiriman pg ON ((pg.pesananid = p.pesananid)))
     LEFT JOIN public.kurir k ON ((k.kuririd = pg.kuririd)))
     LEFT JOIN ( SELECT pembayaran.pesananid,
            sum(pembayaran.jumlah_pembayaran) AS dibayar
           FROM public.pembayaran
          GROUP BY pembayaran.pesananid) b ON ((b.pesananid = p.pesananid)));


ALTER VIEW public.v_status_pesanan OWNER TO postgres;

--
-- TOC entry 256 (class 1259 OID 16725)
-- Name: v_stok_alert; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_stok_alert AS
 SELECT g.nama_gudang,
    pr.nama_produk,
    s.jumlah_stok,
    s.stok_minimum,
    (s.stok_minimum - s.jumlah_stok) AS kekurangan,
    s.tanggal_update
   FROM ((public.stok s
     JOIN public.gudang g ON ((g.gudangid = s.gudangid)))
     JOIN public.produk pr ON ((pr.produkid = s.produkid)))
  WHERE (s.jumlah_stok < s.stok_minimum);


ALTER VIEW public.v_stok_alert OWNER TO postgres;

--
-- TOC entry 4967 (class 2604 OID 16504)
-- Name: detail_pesanan detail_pesananid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_pesanan ALTER COLUMN detail_pesananid SET DEFAULT nextval('public.detail_pesanan_detail_pesananid_seq'::regclass);


--
-- TOC entry 4960 (class 2604 OID 16452)
-- Name: event eventid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.event ALTER COLUMN eventid SET DEFAULT nextval('public.event_eventid_seq'::regclass);


--
-- TOC entry 4961 (class 2604 OID 16462)
-- Name: gift giftid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gift ALTER COLUMN giftid SET DEFAULT nextval('public.gift_giftid_seq'::regclass);


--
-- TOC entry 4958 (class 2604 OID 16426)
-- Name: gudang gudangid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gudang ALTER COLUMN gudangid SET DEFAULT nextval('public.gudang_gudangid_seq'::regclass);


--
-- TOC entry 4959 (class 2604 OID 16437)
-- Name: kurir kuririd; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kurir ALTER COLUMN kuririd SET DEFAULT nextval('public.kurir_kuririd_seq'::regclass);


--
-- TOC entry 4954 (class 2604 OID 16395)
-- Name: pelanggan pelangganid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggan ALTER COLUMN pelangganid SET DEFAULT nextval('public.pelanggan_pelangganid_seq'::regclass);


--
-- TOC entry 4971 (class 2604 OID 16556)
-- Name: pembayaran pembayaranid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran ALTER COLUMN pembayaranid SET DEFAULT nextval('public.pembayaran_pembayaranid_seq'::regclass);


--
-- TOC entry 4980 (class 2604 OID 16660)
-- Name: pemberian_gift pemberian_giftid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemberian_gift ALTER COLUMN pemberian_giftid SET DEFAULT nextval('public.pemberian_gift_pemberian_giftid_seq'::regclass);


--
-- TOC entry 4975 (class 2604 OID 16606)
-- Name: pengembalian_galon pengembalianid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengembalian_galon ALTER COLUMN pengembalianid SET DEFAULT nextval('public.pengembalian_galon_pengembalianid_seq'::regclass);


--
-- TOC entry 4969 (class 2604 OID 16530)
-- Name: pengiriman pengirimanid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman ALTER COLUMN pengirimanid SET DEFAULT nextval('public.pengiriman_pengirimanid_seq'::regclass);


--
-- TOC entry 4963 (class 2604 OID 16476)
-- Name: pesanan pesananid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pesanan ALTER COLUMN pesananid SET DEFAULT nextval('public.pesanan_pesananid_seq'::regclass);


--
-- TOC entry 4973 (class 2604 OID 16578)
-- Name: pinjaman_galon pinjamanid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pinjaman_galon ALTER COLUMN pinjamanid SET DEFAULT nextval('public.pinjaman_galon_pinjamanid_seq'::regclass);


--
-- TOC entry 4957 (class 2604 OID 16413)
-- Name: produk produkid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.produk ALTER COLUMN produkid SET DEFAULT nextval('public.produk_produkid_seq'::regclass);


--
-- TOC entry 4976 (class 2604 OID 16630)
-- Name: stok stokid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok ALTER COLUMN stokid SET DEFAULT nextval('public.stok_stokid_seq'::regclass);


--
-- TOC entry 5255 (class 0 OID 16501)
-- Dependencies: 242
-- Data for Name: detail_pesanan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.detail_pesanan (detail_pesananid, pesananid, produkid, jumlah, subtotal) FROM stdin;
1	1	1	10	200000.00
2	1	3	2	90000.00
3	2	3	10	450000.00
4	2	4	2	120000.00
5	3	1	30	600000.00
6	3	4	20	1200000.00
7	4	1	2	40000.00
8	5	1	40	800000.00
9	5	2	20	300000.00
10	6	3	30	1350000.00
11	6	5	20	700000.00
12	7	1	3	60000.00
13	8	1	10	200000.00
14	8	5	2	70000.00
15	9	2	10	150000.00
16	10	3	10	450000.00
17	10	4	5	300000.00
\.


--
-- TOC entry 5249 (class 0 OID 16449)
-- Dependencies: 236
-- Data for Name: event; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.event (eventid, nama_event, tanggal_event, keterangan) FROM stdin;
1	Hari Pelanggan Nasional 2026	2026-09-04	Apresiasi pelanggan langganan
2	Bazar Kampus IPB	2026-10-10	Stand bazar di kampus
3	Jalan Sehat Warga Dramaga	2026-10-18	Sponsor air minum
4	Tabligh Akbar Masjid Al-Hidayah	2026-10-25	Pesanan besar untuk acara
5	Syukuran Gudang Ciomas	2026-11-01	Pembukaan gudang baru
\.


--
-- TOC entry 5251 (class 0 OID 16459)
-- Dependencies: 238
-- Data for Name: gift; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.gift (giftid, nama_gift, stok_gift, harga_satuan) FROM stdin;
1	Tumbler	100	30000.00
2	Tote Bag	200	15000.00
3	Payung	50	45000.00
4	Sajadah	40	60000.00
5	Kalender Meja	300	10000.00
\.


--
-- TOC entry 5245 (class 0 OID 16423)
-- Dependencies: 232
-- Data for Name: gudang; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.gudang (gudangid, nama_gudang, alamat, penanggung_jawab) FROM stdin;
1	Gudang Utama Dramaga	Jl. Raya Dramaga Km 3, Bogor	Pak Hendra
2	Gudang Bogor Kota	Jl. Suryakencana No. 20, Bogor	Bu Maya
3	Gudang Ciomas	Jl. Ciomas Raya No. 50, Bogor	Pak Dedi
4	Gudang Cibinong	Jl. Raya Bogor Km 43, Cibinong	Pak Rudi
5	Gudang Tajur	Jl. Raya Tajur No. 9, Bogor	Bu Lina
\.


--
-- TOC entry 5247 (class 0 OID 16434)
-- Dependencies: 234
-- Data for Name: kurir; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.kurir (kuririd, nama_kurir, no_hp_kurir, plat_kendaraan) FROM stdin;
1	Agus Setiawan	081300000001	F 1234 AB
2	Bambang Hermawan	081300000002	F 2345 BC
3	Cecep Suryana	081300000003	F 3456 CD
4	Dani Kurniawan	081300000004	F 4567 DE
5	Eko Prasetyo	081300000005	F 5678 EF
\.


--
-- TOC entry 5241 (class 0 OID 16392)
-- Dependencies: 228
-- Data for Name: pelanggan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pelanggan (pelangganid, nama_pelanggan, alamat, no_hp_pelanggan, tipe_pelanggan, tanggal_daftar) FROM stdin;
1	Warung Bu Ratna	Jl. Babakan Raya No. 12, Dramaga, Bogor	081234560001	Langganan	2026-01-10
2	Toko Sumber Rejeki	Jl. Raya Dramaga No. 45, Bogor	081234560002	Langganan	2026-01-15
3	Kantin Fakultas MIPA	Kampus IPB Dramaga, Bogor	081234560003	Langganan	2026-02-01
4	Budi Santoso	Perum Bogor Baru Blok C5, Bogor	081234560004	Umum	2026-03-02
5	Masjid Al-Hidayah	Jl. Ciomas Raya No. 3, Ciomas, Bogor	081234560005	Langganan	2026-03-20
6	Catering Dapur Nusantara	Jl. Pajajaran No. 88, Bogor	081234560006	Langganan	2026-04-05
7	Siti Aminah	Jl. Cibanteng No. 7, Dramaga, Bogor	081234560007	Umum	2026-05-12
8	Rizky Pratama	Jl. Raya Cibinong No. 21, Cibinong	081234560008	Umum	2026-06-01
\.


--
-- TOC entry 5259 (class 0 OID 16553)
-- Dependencies: 246
-- Data for Name: pembayaran; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pembayaran (pembayaranid, pesananid, tanggal_pembayaran, metode_pembayaran, jumlah_pembayaran, status_pembayaran) FROM stdin;
1	1	2026-10-05	Tunai	290000.00	Lunas
2	2	2026-10-07	Transfer	570000.00	Lunas
3	3	2026-10-12	Transfer	1000000.00	Sebagian
4	4	2026-10-18	Tunai	40000.00	Lunas
5	5	2026-10-25	Transfer	500000.00	Sebagian
6	5	2026-11-01	Transfer	300000.00	Sebagian
7	8	2026-11-04	QRIS	270000.00	Lunas
8	10	2026-11-07	Transfer	200000.00	Sebagian
\.


--
-- TOC entry 5267 (class 0 OID 16657)
-- Dependencies: 254
-- Data for Name: pemberian_gift; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pemberian_gift (pemberian_giftid, eventid, pelangganid, giftid, jumlah, tanggal_diberikan) FROM stdin;
1	1	1	2	1	2026-09-04
2	1	2	2	1	2026-09-04
3	2	3	1	10	2026-10-10
4	2	2	3	5	2026-10-10
5	3	1	5	20	2026-10-18
6	4	5	4	30	2026-10-25
7	5	6	5	25	2026-11-01
\.


--
-- TOC entry 5263 (class 0 OID 16603)
-- Dependencies: 250
-- Data for Name: pengembalian_galon; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pengembalian_galon (pengembalianid, pinjamanid, kuririd, tanggal_kembali, jumlah_kembali, kondisi) FROM stdin;
1	1	1	2026-10-20	3	Baik
2	1	\N	2026-10-28	1	Rusak
3	2	2	2026-10-25	20	Baik
4	2	2	2026-11-05	10	Baik
5	3	3	2026-10-30	2	Baik
6	5	4	2026-11-10	5	Baik
\.


--
-- TOC entry 5257 (class 0 OID 16527)
-- Dependencies: 244
-- Data for Name: pengiriman; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pengiriman (pengirimanid, pesananid, kuririd, tanggal_kirim, tanggal_terima, status_kirim) FROM stdin;
1	1	1	2026-10-05 10:00:00	2026-10-05 12:00:00	Diterima
2	2	1	2026-10-07 11:00:00	2026-10-07 13:30:00	Diterima
3	3	2	2026-10-12 13:00:00	2026-10-12 16:00:00	Diterima
4	4	3	2026-10-18 15:00:00	2026-10-18 16:00:00	Diterima
5	5	2	2026-10-25 09:00:00	\N	Dikirim
6	8	4	2026-11-04 10:00:00	\N	Dikirim
7	6	3	\N	\N	Diproses
\.


--
-- TOC entry 5253 (class 0 OID 16473)
-- Dependencies: 240
-- Data for Name: pesanan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pesanan (pesananid, pelangganid, gudangid, tanggal_pesan, total_harga, status_pesanan) FROM stdin;
1	1	1	2026-10-05 08:15:00	290000.00	Selesai
2	2	1	2026-10-07 09:30:00	570000.00	Selesai
3	3	2	2026-10-12 10:00:00	1800000.00	Selesai
4	4	1	2026-10-18 14:20:00	40000.00	Selesai
5	5	3	2026-10-25 07:45:00	1100000.00	Dikirim
6	6	2	2026-10-30 11:10:00	2050000.00	Diproses
8	1	1	2026-11-04 08:30:00	270000.00	Dikirim
9	8	3	2026-11-05 13:00:00	150000.00	Dibatalkan
10	2	1	2026-11-07 09:00:00	750000.00	Baru
7	7	1	2026-11-02 16:00:00	60000.00	Baru
\.


--
-- TOC entry 5261 (class 0 OID 16575)
-- Dependencies: 248
-- Data for Name: pinjaman_galon; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pinjaman_galon (pinjamanid, pelangganid, pengirimanid, jumlah_galon, deposit, tanggal_pinjam, status_pinjaman) FROM stdin;
1	1	1	10	500000.00	2026-10-05	Sebagian
2	3	3	30	1500000.00	2026-10-12	Lunas
3	4	4	2	100000.00	2026-10-18	Lunas
4	5	5	60	3000000.00	2026-10-25	Dipinjam
5	1	6	10	500000.00	2026-11-04	Sebagian
\.


--
-- TOC entry 5243 (class 0 OID 16410)
-- Dependencies: 230
-- Data for Name: produk; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.produk (produkid, nama_produk, jenis, ukuran, harga) FROM stdin;
1	Galon Isi Ulang 19 L	Galon	19 L	20000.00
2	Galon Isi Ulang 12 L	Galon	12 L	15000.00
3	Air Kemasan Botol 600 mL (dus)	Botol	600 mL	45000.00
4	Air Kemasan Botol 1500 mL (dus)	Botol	1500 mL	60000.00
5	Air Kemasan Botol 330 mL (dus)	Botol	330 mL	35000.00
\.


--
-- TOC entry 5265 (class 0 OID 16627)
-- Dependencies: 252
-- Data for Name: stok; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.stok (stokid, gudangid, produkid, jumlah_stok, stok_minimum, tanggal_update) FROM stdin;
2	1	2	60	20	2026-12-20 04:42:23.069154
3	1	3	80	40	2026-12-20 04:42:23.069154
4	1	4	25	30	2026-12-20 04:42:23.069154
5	1	5	50	20	2026-12-20 04:42:23.069154
6	2	1	70	40	2026-12-20 04:42:23.069154
7	2	2	30	15	2026-12-20 04:42:23.069154
8	2	3	35	40	2026-12-20 04:42:23.069154
9	2	4	60	30	2026-12-20 04:42:23.069154
10	2	5	45	20	2026-12-20 04:42:23.069154
11	3	1	15	30	2026-12-20 04:42:23.069154
12	3	2	25	15	2026-12-20 04:42:23.069154
13	3	3	50	30	2026-12-20 04:42:23.069154
14	3	4	40	20	2026-12-20 04:42:23.069154
15	3	5	10	10	2026-12-20 04:42:23.069154
1	1	1	119	50	2026-12-20 04:42:23.069154
\.


--
-- TOC entry 5287 (class 0 OID 0)
-- Dependencies: 241
-- Name: detail_pesanan_detail_pesananid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.detail_pesanan_detail_pesananid_seq', 24, true);


--
-- TOC entry 5288 (class 0 OID 0)
-- Dependencies: 235
-- Name: event_eventid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.event_eventid_seq', 5, true);


--
-- TOC entry 5289 (class 0 OID 0)
-- Dependencies: 237
-- Name: gift_giftid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.gift_giftid_seq', 5, true);


--
-- TOC entry 5290 (class 0 OID 0)
-- Dependencies: 231
-- Name: gudang_gudangid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.gudang_gudangid_seq', 5, true);


--
-- TOC entry 5291 (class 0 OID 0)
-- Dependencies: 233
-- Name: kurir_kuririd_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.kurir_kuririd_seq', 5, true);


--
-- TOC entry 5292 (class 0 OID 0)
-- Dependencies: 227
-- Name: pelanggan_pelangganid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pelanggan_pelangganid_seq', 9, false);


--
-- TOC entry 5293 (class 0 OID 0)
-- Dependencies: 245
-- Name: pembayaran_pembayaranid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pembayaran_pembayaranid_seq', 21, true);


--
-- TOC entry 5294 (class 0 OID 0)
-- Dependencies: 253
-- Name: pemberian_gift_pemberian_giftid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pemberian_gift_pemberian_giftid_seq', 16, true);


--
-- TOC entry 5295 (class 0 OID 0)
-- Dependencies: 249
-- Name: pengembalian_galon_pengembalianid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pengembalian_galon_pengembalianid_seq', 9, true);


--
-- TOC entry 5296 (class 0 OID 0)
-- Dependencies: 243
-- Name: pengiriman_pengirimanid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pengiriman_pengirimanid_seq', 10, true);


--
-- TOC entry 5297 (class 0 OID 0)
-- Dependencies: 239
-- Name: pesanan_pesananid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pesanan_pesananid_seq', 11, false);


--
-- TOC entry 5298 (class 0 OID 0)
-- Dependencies: 247
-- Name: pinjaman_galon_pinjamanid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pinjaman_galon_pinjamanid_seq', 8, true);


--
-- TOC entry 5299 (class 0 OID 0)
-- Dependencies: 229
-- Name: produk_produkid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.produk_produkid_seq', 8, true);


--
-- TOC entry 5300 (class 0 OID 0)
-- Dependencies: 251
-- Name: stok_stokid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.stok_stokid_seq', 15, true);


--
-- TOC entry 5030 (class 2606 OID 16513)
-- Name: detail_pesanan detail_pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT detail_pesanan_pkey PRIMARY KEY (detail_pesananid);


--
-- TOC entry 5021 (class 2606 OID 16457)
-- Name: event event_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.event
    ADD CONSTRAINT event_pkey PRIMARY KEY (eventid);


--
-- TOC entry 5023 (class 2606 OID 16471)
-- Name: gift gift_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gift
    ADD CONSTRAINT gift_pkey PRIMARY KEY (giftid);


--
-- TOC entry 5011 (class 2606 OID 16430)
-- Name: gudang gudang_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gudang
    ADD CONSTRAINT gudang_pkey PRIMARY KEY (gudangid);


--
-- TOC entry 5015 (class 2606 OID 16443)
-- Name: kurir kurir_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kurir
    ADD CONSTRAINT kurir_pkey PRIMARY KEY (kuririd);


--
-- TOC entry 5004 (class 2606 OID 16406)
-- Name: pelanggan pelanggan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggan
    ADD CONSTRAINT pelanggan_pkey PRIMARY KEY (pelangganid);


--
-- TOC entry 5040 (class 2606 OID 16568)
-- Name: pembayaran pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pkey PRIMARY KEY (pembayaranid);


--
-- TOC entry 5052 (class 2606 OID 16669)
-- Name: pemberian_gift pemberian_gift_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemberian_gift
    ADD CONSTRAINT pemberian_gift_pkey PRIMARY KEY (pemberian_giftid);


--
-- TOC entry 5046 (class 2606 OID 16615)
-- Name: pengembalian_galon pengembalian_galon_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengembalian_galon
    ADD CONSTRAINT pengembalian_galon_pkey PRIMARY KEY (pengembalianid);


--
-- TOC entry 5035 (class 2606 OID 16539)
-- Name: pengiriman pengiriman_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT pengiriman_pkey PRIMARY KEY (pengirimanid);


--
-- TOC entry 5028 (class 2606 OID 16489)
-- Name: pesanan pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_pkey PRIMARY KEY (pesananid);


--
-- TOC entry 5043 (class 2606 OID 16591)
-- Name: pinjaman_galon pinjaman_galon_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pinjaman_galon
    ADD CONSTRAINT pinjaman_galon_pkey PRIMARY KEY (pinjamanid);


--
-- TOC entry 5009 (class 2606 OID 16421)
-- Name: produk produk_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.produk
    ADD CONSTRAINT produk_pkey PRIMARY KEY (produkid);


--
-- TOC entry 5048 (class 2606 OID 16643)
-- Name: stok stok_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok
    ADD CONSTRAINT stok_pkey PRIMARY KEY (stokid);


--
-- TOC entry 5032 (class 2606 OID 16515)
-- Name: detail_pesanan uq_detail_pesanan_produk; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT uq_detail_pesanan_produk UNIQUE (pesananid, produkid);


--
-- TOC entry 5054 (class 2606 OID 16671)
-- Name: pemberian_gift uq_gift_event_pelanggan; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemberian_gift
    ADD CONSTRAINT uq_gift_event_pelanggan UNIQUE (eventid, pelangganid);


--
-- TOC entry 5013 (class 2606 OID 16432)
-- Name: gudang uq_gudang_nama; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gudang
    ADD CONSTRAINT uq_gudang_nama UNIQUE (nama_gudang);


--
-- TOC entry 5017 (class 2606 OID 16445)
-- Name: kurir uq_kurir_hp; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kurir
    ADD CONSTRAINT uq_kurir_hp UNIQUE (no_hp_kurir);


--
-- TOC entry 5019 (class 2606 OID 16447)
-- Name: kurir uq_kurir_plat; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kurir
    ADD CONSTRAINT uq_kurir_plat UNIQUE (plat_kendaraan);


--
-- TOC entry 5006 (class 2606 OID 16408)
-- Name: pelanggan uq_pelanggan_hp; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggan
    ADD CONSTRAINT uq_pelanggan_hp UNIQUE (no_hp_pelanggan);


--
-- TOC entry 5037 (class 2606 OID 16541)
-- Name: pengiriman uq_pengiriman_pesanan; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT uq_pengiriman_pesanan UNIQUE (pesananid);


--
-- TOC entry 5050 (class 2606 OID 16645)
-- Name: stok uq_stok_gudang_produk; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok
    ADD CONSTRAINT uq_stok_gudang_produk UNIQUE (gudangid, produkid);


--
-- TOC entry 5001 (class 1259 OID 16687)
-- Name: idx_pelanggan_nama; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pelanggan_nama ON public.pelanggan USING btree (nama_pelanggan);


--
-- TOC entry 5002 (class 1259 OID 16688)
-- Name: idx_pelanggan_tipe; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pelanggan_tipe ON public.pelanggan USING btree (tipe_pelanggan);


--
-- TOC entry 5038 (class 1259 OID 16693)
-- Name: idx_pembayaran_pesanan_tgl; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pembayaran_pesanan_tgl ON public.pembayaran USING btree (pesananid, tanggal_pembayaran);


--
-- TOC entry 5044 (class 1259 OID 16695)
-- Name: idx_pengembalian_kondisi; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pengembalian_kondisi ON public.pengembalian_galon USING btree (kondisi);


--
-- TOC entry 5033 (class 1259 OID 16692)
-- Name: idx_pengiriman_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pengiriman_status ON public.pengiriman USING btree (status_kirim);


--
-- TOC entry 5024 (class 1259 OID 16696)
-- Name: idx_pesanan_pelanggan_tgl; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pesanan_pelanggan_tgl ON public.pesanan USING btree (pelangganid, tanggal_pesan);


--
-- TOC entry 5025 (class 1259 OID 16691)
-- Name: idx_pesanan_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pesanan_status ON public.pesanan USING btree (status_pesanan);


--
-- TOC entry 5026 (class 1259 OID 16690)
-- Name: idx_pesanan_tanggal; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pesanan_tanggal ON public.pesanan USING btree (tanggal_pesan);


--
-- TOC entry 5041 (class 1259 OID 16694)
-- Name: idx_pinjaman_status; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pinjaman_status ON public.pinjaman_galon USING btree (status_pinjaman);


--
-- TOC entry 5007 (class 1259 OID 16689)
-- Name: idx_produk_nama; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_produk_nama ON public.produk USING btree (nama_produk);


--
-- TOC entry 5072 (class 2620 OID 16700)
-- Name: detail_pesanan trg_detail_after_change; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_detail_after_change AFTER INSERT OR DELETE OR UPDATE ON public.detail_pesanan FOR EACH ROW EXECUTE FUNCTION public.fn_trg_total_pesanan();


--
-- TOC entry 5073 (class 2620 OID 16698)
-- Name: detail_pesanan trg_detail_bi_bu; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_detail_bi_bu BEFORE INSERT OR UPDATE ON public.detail_pesanan FOR EACH ROW EXECUTE FUNCTION public.fn_trg_detail_pesanan();


--
-- TOC entry 5081 (class 2620 OID 16719)
-- Name: pemberian_gift trg_gift_ai_ad; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_gift_ai_ad AFTER INSERT OR DELETE ON public.pemberian_gift FOR EACH ROW EXECUTE FUNCTION public.fn_trg_gift();


--
-- TOC entry 5082 (class 2620 OID 16718)
-- Name: pemberian_gift trg_gift_bi; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_gift_bi BEFORE INSERT ON public.pemberian_gift FOR EACH ROW EXECUTE FUNCTION public.fn_trg_gift();


--
-- TOC entry 5077 (class 2620 OID 16702)
-- Name: pembayaran trg_pembayaran_bi; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pembayaran_bi BEFORE INSERT ON public.pembayaran FOR EACH ROW EXECUTE FUNCTION public.fn_trg_pembayaran();


--
-- TOC entry 5079 (class 2620 OID 16716)
-- Name: pengembalian_galon trg_pengembalian_ai_ad; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pengembalian_ai_ad AFTER INSERT OR DELETE ON public.pengembalian_galon FOR EACH ROW EXECUTE FUNCTION public.fn_trg_status_pinjaman_sync();


--
-- TOC entry 5080 (class 2620 OID 16714)
-- Name: pengembalian_galon trg_pengembalian_bi; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pengembalian_bi BEFORE INSERT ON public.pengembalian_galon FOR EACH ROW EXECUTE FUNCTION public.fn_trg_pengembalian_galon();


--
-- TOC entry 5074 (class 2620 OID 16710)
-- Name: pengiriman trg_pengiriman_ai_au; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pengiriman_ai_au AFTER INSERT OR UPDATE ON public.pengiriman FOR EACH ROW EXECUTE FUNCTION public.fn_trg_pengiriman_sync_pesanan();


--
-- TOC entry 5075 (class 2620 OID 16706)
-- Name: pengiriman trg_pengiriman_bi; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pengiriman_bi BEFORE INSERT ON public.pengiriman FOR EACH ROW EXECUTE FUNCTION public.fn_trg_pengiriman_bi();


--
-- TOC entry 5076 (class 2620 OID 16708)
-- Name: pengiriman trg_pengiriman_bu; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pengiriman_bu BEFORE UPDATE ON public.pengiriman FOR EACH ROW EXECUTE FUNCTION public.fn_trg_pengiriman_bu();


--
-- TOC entry 5071 (class 2620 OID 16704)
-- Name: pesanan trg_pesanan_bu; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pesanan_bu BEFORE UPDATE ON public.pesanan FOR EACH ROW EXECUTE FUNCTION public.fn_trg_pesanan_status();


--
-- TOC entry 5078 (class 2620 OID 16712)
-- Name: pinjaman_galon trg_pinjaman_bi; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_pinjaman_bi BEFORE INSERT ON public.pinjaman_galon FOR EACH ROW EXECUTE FUNCTION public.fn_trg_pinjaman_galon();


--
-- TOC entry 5057 (class 2606 OID 16780)
-- Name: detail_pesanan fk_detail_pesanan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT fk_detail_pesanan FOREIGN KEY (pesananid) REFERENCES public.pesanan(pesananid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5058 (class 2606 OID 16785)
-- Name: detail_pesanan fk_detail_produk; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT fk_detail_produk FOREIGN KEY (produkid) REFERENCES public.produk(produkid) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 5061 (class 2606 OID 16800)
-- Name: pembayaran fk_pembayaran_pesanan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (pesananid) REFERENCES public.pesanan(pesananid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5064 (class 2606 OID 16820)
-- Name: pengembalian_galon fk_pengembalian_kurir; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengembalian_galon
    ADD CONSTRAINT fk_pengembalian_kurir FOREIGN KEY (kuririd) REFERENCES public.kurir(kuririd) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- TOC entry 5065 (class 2606 OID 16815)
-- Name: pengembalian_galon fk_pengembalian_pinjaman; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengembalian_galon
    ADD CONSTRAINT fk_pengembalian_pinjaman FOREIGN KEY (pinjamanid) REFERENCES public.pinjaman_galon(pinjamanid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5059 (class 2606 OID 16795)
-- Name: pengiriman fk_pengiriman_kurir; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT fk_pengiriman_kurir FOREIGN KEY (kuririd) REFERENCES public.kurir(kuririd) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 5060 (class 2606 OID 16790)
-- Name: pengiriman fk_pengiriman_pesanan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT fk_pengiriman_pesanan FOREIGN KEY (pesananid) REFERENCES public.pesanan(pesananid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5055 (class 2606 OID 16775)
-- Name: pesanan fk_pesanan_gudang; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT fk_pesanan_gudang FOREIGN KEY (gudangid) REFERENCES public.gudang(gudangid) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 5056 (class 2606 OID 16770)
-- Name: pesanan fk_pesanan_pelanggan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (pelangganid) REFERENCES public.pelanggan(pelangganid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5068 (class 2606 OID 16835)
-- Name: pemberian_gift fk_pg_event; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemberian_gift
    ADD CONSTRAINT fk_pg_event FOREIGN KEY (eventid) REFERENCES public.event(eventid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5069 (class 2606 OID 16845)
-- Name: pemberian_gift fk_pg_gift; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemberian_gift
    ADD CONSTRAINT fk_pg_gift FOREIGN KEY (giftid) REFERENCES public.gift(giftid) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- TOC entry 5070 (class 2606 OID 16840)
-- Name: pemberian_gift fk_pg_pelanggan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemberian_gift
    ADD CONSTRAINT fk_pg_pelanggan FOREIGN KEY (pelangganid) REFERENCES public.pelanggan(pelangganid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5062 (class 2606 OID 16805)
-- Name: pinjaman_galon fk_pinjaman_pelanggan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pinjaman_galon
    ADD CONSTRAINT fk_pinjaman_pelanggan FOREIGN KEY (pelangganid) REFERENCES public.pelanggan(pelangganid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5063 (class 2606 OID 16810)
-- Name: pinjaman_galon fk_pinjaman_pengiriman; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pinjaman_galon
    ADD CONSTRAINT fk_pinjaman_pengiriman FOREIGN KEY (pengirimanid) REFERENCES public.pengiriman(pengirimanid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5066 (class 2606 OID 16825)
-- Name: stok fk_stok_gudang; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok
    ADD CONSTRAINT fk_stok_gudang FOREIGN KEY (gudangid) REFERENCES public.gudang(gudangid) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- TOC entry 5067 (class 2606 OID 16830)
-- Name: stok fk_stok_produk; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok
    ADD CONSTRAINT fk_stok_produk FOREIGN KEY (produkid) REFERENCES public.produk(produkid) ON UPDATE CASCADE ON DELETE CASCADE;


-- Completed on 2026-12-20 07:07:58

--
-- PostgreSQL database dump complete
--

\unrestrict 3TQEyuLP0FpIR8nRXRog99YZgTiqhO5sSguU35hJcEGLhedAo2sp5VSAQJjx2XZ

