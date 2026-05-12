<?php if (!empty($mxClienteLayout)): ?>
    </main>
</div>
<?php else: ?>
        </main>
    </div>
</div>
<?php endif; ?>
<script>
(function(){
  var cb = document.getElementById('nav-toggle');
  if (!cb) return;
  document.querySelectorAll('.sidebar-nav a').forEach(function(a){
    a.addEventListener('click', function(){ cb.checked = false; });
  });
})();
</script>
</body>
</html>
