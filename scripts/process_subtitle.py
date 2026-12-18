import sys
import os
import subprocess
import re

def is_youtube_url(url):
    youtube_patterns = [
        r'^(https?://)?(www\.)?(youtube\.com|youtu\.?be)/.+$',
        r'^(https?://)?(www\.)?(youtube\.com/embed)/.+$'
    ]
    for pattern in youtube_patterns:
        if re.match(pattern, url):
            return True
    return False

def extract_youtube_video_id(url):
    # Ekstrak video ID dari berbagai format URL YouTube
    patterns = [
        r'(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#]+)',
        r'youtube\.com\/shorts\/([^&\n?#]+)'
    ]
    for pattern in patterns:
        match = re.search(pattern, url)
        if match:
            return match.group(1)
    return None

def download_youtube_audio(youtube_url, output_audio, ffmpeg_path):
    try:
        print(f"Downloading audio from YouTube: {youtube_url}")
        
        video_id = extract_youtube_video_id(youtube_url)
        if not video_id:
            print("Error: Could not extract YouTube video ID")
            return False
        
        # Gunakan yt-dlp dengan konfigurasi yang sederhana dan stabil
        import yt_dlp
        
        ydl_opts = {
            'format': 'bestaudio/best',
            'postprocessors': [{
                'key': 'FFmpegExtractAudio',
                'preferredcodec': 'wav',
                'preferredquality': '192',
            }],
            'outtmpl': output_audio.replace('.wav', ''),
            'quiet': False,
            'no_warnings': False,
            'nocheckcertificate': True,
            'ignoreerrors': False,
            'extractaudio': True,
            'audioformat': 'wav',
            'noplaylist': True,
            'ffmpeg_location': ffmpeg_path,
        }
        
        with yt_dlp.YoutubeDL(ydl_opts) as ydl:
            ydl.download([youtube_url])
        
        # Pastikan file berhasil di-download
        expected_file = output_audio
        if os.path.exists(expected_file):
            print(f"Successfully downloaded audio to: {expected_file}")
            return True
        else:
            print(f"Error: Could not find downloaded audio file at {expected_file}")
            return False
            
    except ImportError:
        print("Error: yt-dlp not found. Please install it with 'pip install yt-dlp'")
        return False
    except Exception as e:
        print(f"YouTube download error: {str(e)}")
        import traceback
        print(traceback.format_exc())
        return False

def find_ffmpeg():
    # Coba lokasi umum
    possible_paths = [
        'ffmpeg',
        'C:\\ProgramData\\chocolatey\\bin\\ffmpeg.exe',
        'C:\\ffmpeg\\bin\\ffmpeg.exe',
        '/usr/bin/ffmpeg',
        '/usr/local/bin/ffmpeg'
    ]
    
    for path in possible_paths:
        try:
            if os.path.isfile(path):
                return path
            # Coba cek via where/which
            result = subprocess.run([path, '-version'], capture_output=True, text=True, timeout=5)
            if result.returncode == 0:
                return path
        except:
            continue
    
    # Coba cari di PATH
    try:
        result = subprocess.run(['where', 'ffmpeg'], capture_output=True, text=True, shell=True)
        if result.returncode == 0:
            paths = result.stdout.strip().split('\n')
            if paths and paths[0]:
                return paths[0].strip()
    except:
        pass
    
    return None

def extract_audio(input_video, output_audio, ffmpeg_path):
    try:
        print(f"Extracting audio from: {input_video}")
        print(f"Saving audio to: {output_audio}")
        print(f"Using FFmpeg at: {ffmpeg_path}")
        
        # Gunakan subprocess langsung untuk menghindari masalah dengan ffmpeg-python
        cmd = [
            ffmpeg_path,
            '-i', input_video,
            '-ac', '1',
            '-ar', '16000',
            '-y',
            output_audio
        ]
        
        print(f"Running command: {' '.join(cmd)}")
        
        result = subprocess.run(cmd, capture_output=True, text=True)
        
        if result.returncode != 0:
            print(f"FFmpeg stderr: {result.stderr}")
            print(f"FFmpeg stdout: {result.stdout}")
            return False
        return True
    except Exception as e:
        print(f"Extract audio error: {str(e)}")
        import traceback
        print(traceback.format_exc())
        return False

def transcribe_audio(audio_path, output_path, format='vtt', language='id'):
    try:
        print(f"Transcribing audio: {audio_path}")
        print(f"Saving subtitle to: {output_path}")
        
        from faster_whisper import WhisperModel
        
        model = WhisperModel("small", device="cpu", compute_type="int8")
        segments, info = model.transcribe(audio_path, language=language, beam_size=5)
        
        # Generate subtitle file
        with open(output_path, 'w', encoding='utf8') as f:
            if format == 'vtt':
                f.write("WEBVTT\n\n")
            
            for i, segment in enumerate(segments):
                start = format_time(segment.start)
                end = format_time(segment.end)
                text = segment.text.strip()
                
                if format == 'vtt':
                    f.write(f"{start} --> {end}\n{text}\n\n")
                elif format == 'srt':
                    f.write(f"{i+1}\n{start.replace('.', ',')} --> {end.replace('.', ',')}\n{text}\n\n")
        
        print("Transcription completed!")
        return True
    except ImportError:
        print("Error: faster_whisper not found. Please install it with 'pip install faster-whisper'")
        return False
    except Exception as e:
        print(f"Transcription error: {str(e)}")
        import traceback
        print(traceback.format_exc())
        return False

def format_time(seconds):
    hours = int(seconds // 3600)
    minutes = int((seconds % 3600) // 60)
    secs = int(seconds % 60)
    millis = int((seconds % 1) * 1000)
    return f"{hours:02d}:{minutes:02d}:{secs:02d}.{millis:03d}"

if __name__ == "__main__":
    print(f"Python script started with args: {sys.argv}")
    
    if len(sys.argv) != 4:
        print("Usage: python process_subtitle.py <input_video_or_youtube_url> <output_subtitle> <format>")
        sys.exit(1)
    
    input_source = sys.argv[1]
    output_subtitle = sys.argv[2]
    subtitle_format = sys.argv[3]
    
    # Cari FFmpeg
    ffmpeg_path = find_ffmpeg()
    if not ffmpeg_path:
        print("Error: FFmpeg not found!")
        sys.exit(1)
    
    # Temp audio di direktori script
    script_dir = os.path.dirname(os.path.abspath(__file__))
    temp_audio = os.path.join(script_dir, "temp_audio.wav")
    
    # Pastikan direktori output ada
    output_dir = os.path.dirname(output_subtitle)
    if output_dir and not os.path.exists(output_dir):
        os.makedirs(output_dir, exist_ok=True)
    
    print(f"Script directory: {script_dir}")
    print(f"Temp audio path: {temp_audio}")
    print(f"Input source: {input_source}")
    
    success = False
    
    # Cek apakah input adalah YouTube URL atau file lokal
    if is_youtube_url(input_source):
        print("Detected YouTube URL")
        success = download_youtube_audio(input_source, temp_audio, ffmpeg_path)
    else:
        print("Detected local file")
        success = extract_audio(input_source, temp_audio, ffmpeg_path)
    
    if not success:
        sys.exit(1)
    
    # Transcribe audio
    if not transcribe_audio(temp_audio, output_subtitle, subtitle_format):
        if os.path.exists(temp_audio):
            try:
                os.remove(temp_audio)
            except:
                pass
        sys.exit(1)
    
    # Clean up
    if os.path.exists(temp_audio):
        try:
            os.remove(temp_audio)
        except:
            pass
    
    print("Script completed successfully!")
    sys.exit(0)
