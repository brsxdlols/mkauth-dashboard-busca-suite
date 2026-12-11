// Client contract fixture; coordinator scheduling/concurrency has its own integration tests.
module.exports=function(fetch){
 const jobs=new Map();
 return {jobs,api:{register(key,options){
  if(jobs.has(key))return jobs.get(key).handle;
  const job={options,pending:null,ran:false};
  const execute=(force)=>{
   if(options.active&&!options.active())return Promise.resolve();
   if(job.pending)return job.pending;
   job.ran=true;
   job.pending=Promise.resolve().then(()=>options.run({force,json:async(url,init)=>{
    const response=await fetch(url,init);
    if(!response.ok){const error=new Error('HTTP '+response.status);error.status=response.status;throw error;}
    return response.json();
   }})).then(data=>options.onData&&options.onData(data,{shared:false}),error=>options.onError&&options.onError(error)).finally(()=>{job.pending=null;});
   return job.pending;
  };
  job.handle={trigger:()=>execute(true),stop(){},setInterval(ms){options.interval=ms;}};
  jobs.set(key,job);
  if(!options.passive)queueMicrotask(()=>{if(!job.ran)execute(false);});
  return job.handle;
 }}};
};
