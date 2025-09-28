@extends('layouts.app')


const chunkSize = 1024 * 256; // 256KB per chunk
const totalChunks = Math.ceil(file.size / chunkSize);


// calculate checksum
const checksum = await calculateChecksum(file);


// init upload
const initRes = await axios.post('/api/upload/init', {
filename: file.name,
total_chunks: totalChunks,
checksum: checksum
});
const uuid = initRes.data.uuid;


// send chunks
for (let i=0; i<totalChunks; i++) {
const start = i * chunkSize;
const end = Math.min(start + chunkSize, file.size);
const blob = file.slice(start, end);
const form = new FormData();
form.append('chunk_index', i);
form.append('file', blob);
await axios.post(`/api/upload/${uuid}/chunk`, form);
progress.innerHTML = `Uploaded chunk ${i+1} of ${totalChunks}`;
}


// complete
const completeRes = await axios.post(`/api/upload/${uuid}/complete`, { checksum });
progress.innerHTML = `✅ Upload complete. Image ID: ${completeRes.data.image.id}`;
}


// checksum calculation with spark-md5 (or sha256 if backend expects it)
async function calculateChecksum(file) {
return new Promise((resolve, reject) => {
const chunkSize = 2097152;
const spark = new SparkMD5.ArrayBuffer();
const fileReader = new FileReader();
let cursor = 0;


fileReader.onload = e => {
spark.append(e.target.result);
cursor += chunkSize;
if (cursor < file.size) {
loadNext();
} else {
resolve(spark.end());
}
};
fileReader.onerror = () => reject('Error calculating checksum');


function loadNext() {
const slice = file.slice(cursor, cursor + chunkSize);
fileReader.readAsArrayBuffer(slice);
}
loadNext();
});
}
</script>
@endsection